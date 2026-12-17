<?php
namespace Modules\OpenSimDispatch\Services;

use App\Models\{Airport,Flight,User};
use Illuminate\Support\Collection;
use Modules\OpenSimDispatch\Services\{DispatchAirports,DispatchEligibility,DispatchSchema};
use Modules\OpenSimCharter\Services\{CharterRangeService,CharterRunwayService};

class FreeRouteRecommendations
{
    public function runwayChecks(\App\Models\Aircraft $aircraft,string $from,string $to,array $phases=['takeoff','landing']):array
    {
        $checks=[];
        $runways=class_exists(\Modules\OpenSimCharter\Services\CharterRunwayService::class)?app(\Modules\OpenSimCharter\Services\CharterRunwayService::class):null;
        foreach(['takeoff'=>$from,'landing'=>$to] as $phase=>$airport){
            if (!in_array($phase,$phases,true)) continue;
            $rows=$runways?->runways($airport) ?? [];
            $known=$rows && $runways->profile($aircraft);
            $issues=$runways?$runways->issues($aircraft,$from,$to,[$phase]):['Runway planning data is unavailable.'];
            // Generic dimensions are advisory; closure, surface/phase prohibitions and explicit restrictions stay blocking.
            $genericMismatch=$known&&$issues&&!$runways->hasTypeProfile($aircraft)
                &&str_contains(implode(' ',$issues),'has no suitable ')
                &&$runways->fits($rows,['takeoff_m'=>1,'landing_m'=>1,'width_m'=>1],$phase);
            $longest = max(array_map(fn($r) => (int)($r['length_m'] ?? (($r['length'] ?? 0)*.3048)), $rows) ?: [0]);
            $checks[]=['key'=>$phase,'label'=>$airport.' '.($phase==='takeoff'?'departure':'arrival').' runway','genericReview'=>(bool)$genericMismatch,'state'=>$known?($issues?($genericMismatch?'review':'fail'):'pass'):'review',
                'message'=>!$known?'Runway profile or airport data is missing. Verify suitability in SimBrief and the aircraft performance documentation.':($genericMismatch?$airport.' longest recorded runway: '.$longest.' m. Generic screen: '.$runways->profile($aircraft)[$phase.'_m'].' m long and '.$runways->profile($aircraft)['width_m'].' m wide. Confirm performance in SimBrief.':($issues?implode(' ',$issues):'Meets the airline’s conservative runway planning screen.'))];
        }
        return $checks;
    }

    public function suggest(User $user,Collection $fleet,array $filters,?int $budget,int $allowance,?int $minimumBudget=null,int $limit=6):Collection
    {
        return $this->routes($user,$fleet,$filters,$budget,$allowance,$minimumBudget,$limit,false);
    }

    /** Read-only alternatives. No reservation or dispatch action uses this context. */
    public function alternatives(User $user,Collection $fleet,array $filters,?int $budget,int $allowance,?int $minimumBudget):Collection
    {
        return $this->routes($user,$fleet,$filters,$budget,$allowance,$minimumBudget,6,true)
            ->map(fn($row)=>['planningOnly'=>true]+$row);
    }

    private function routes(User $user,Collection $fleet,array $filters,?int $budget,int $allowance,?int $minimumBudget,int $limit,bool $alternatives):Collection
    {
        $empty=collect();
        if($budget!==null && $budget<=$allowance) return $empty;
        if(!check_module('OpenSimCharter') || !class_exists(CharterRangeService::class) || !class_exists(CharterRunwayService::class)) return $empty;
        $schema=app(DispatchSchema::class);
        if(!$schema->ready() || !$schema->policy()['enabled']) return $empty;
        // A flight number or callsign search must not silently become a different operation.
        if(!empty($filters['flight_number']) || !empty($filters['callsign']) || !empty($filters['flight_type'])) return $empty;
        $eligibility=app(DispatchEligibility::class);$context=$eligibility->context($user);
        if ($alternatives) {
            // The caller supplies only this pilot's reserved tails. Preserve every other pilot's holds.
            $ids=$fleet->pluck('id')->all();
            // Compare routes during our own flight without changing the dispatch service or its live state.
            $context['pilot_flying']=false;
            $context['flying']=app(\Modules\OpenSimCore\Services\CurrentFlightService::class)->query()
                ->whereIn('aircraft_id',$ids)->where('user_id','!=',$user->id)->pluck('aircraft_id')->all();
            $context['booked']=\App\Models\Bid::whereIn('aircraft_id',$ids)
                ->where('user_id','!=',$user->id)->pluck('aircraft_id')->all();
            $context['planned']=\App\Models\SimBrief::whereIn('aircraft_id',$ids)->whereNull('pirep_id')
                ->where('user_id','!=',$user->id)->pluck('aircraft_id')->all();
        }
        $type=$filters['aircraft'] ?: ($filters['icao_type']??'');
        $fleet->loadMissing('subfleet.airline');
        $fleet=$fleet->filter(fn($a)=>(!$type || strcasecmp($a->icao,$type)===0)
            && (empty($filters['subfleet_id']) || (int)$a->subfleet_id===(int)$filters['subfleet_id'])
            && (empty($filters['airline_id']) || (int)$a->subfleet->airline_id===(int)$filters['airline_id']));
        $origins=Airport::whereIn('id',$fleet->pluck('airport_id')->unique())->whereRaw('LENGTH(id) = 4');
        if(setting('pilots.only_flights_from_current')) $origins->where('id',$user->curr_airport_id?:$user->home_airport_id);
        if(trim((string)$filters['departure'])!=='') app(TimeFlightFinder::class)->airportSearch($origins,$filters['departure']);
        $destinations=Airport::whereNotNull('lat')->whereNotNull('lon')->whereRaw('LENGTH(id) = 4');
        if(trim((string)$filters['q'])!=='') app(TimeFlightFinder::class)->airportSearch($destinations,$filters['q']);
        if(!empty($filters['region'])) $destinations->where('region',$filters['region']);
        if(!empty($filters['country']))$destinations->whereIn('country',FlightDiscovery::countries($filters['country']));
        if(!empty($filters['_excluded']))$destinations->whereNotIn('id',$filters['_excluded']);
        $destinations=$destinations->orderBy('id')->get(['id','icao','iata','name','location','region','country','lat','lon']);
        $distance=app(DispatchAirports::class);$range=app(CharterRangeService::class);$runways=app(CharterRunwayService::class);$rows=collect();
        foreach($origins->orderBy('id')->limit(3)->get() as $from) {
            $tails=$fleet->where('airport_id',$from->id)->filter(fn($a)=>$eligibility->reason($user,$a,$from->id,$context)===null)->unique('icao');
            if($tails->isEmpty()) continue;
            $schedule=Flight::where('dpt_airport_id',$from->id);
            if(method_exists(Flight::class,'scopeOperatingOn')) $schedule->operatingOn();
            else $schedule->where('active',true)->where('visible',true);
            $scheduled=$schedule->pluck('arr_airport_id');
            $departures=[];
            foreach($tails as $tail){
                $check=$this->runwayChecks($tail,$from->id,$from->id,['takeoff'])[0];
                // Allow only a generic weight-band advisory at the pilot's existing station.
                if($check['state']==='pass' || ($check['genericReview'] && $from->id===($user->curr_airport_id?:$user->home_airport_id))){
                    $departures[$tail->id]=$check;
                }
            }
            $tails=$tails->filter(fn($tail)=>isset($departures[$tail->id]));
            if($tails->isEmpty()) continue;
            $nearby=$destinations->filter(fn($to)=>$to->id!==$from->id && !$scheduled->contains($to->id))->map(function($to)use($distance,$from){
                try{return ['airport'=>$to,'distance'=>$distance->distance($from,$to)];}catch(\Illuminate\Validation\ValidationException $e){return null;}
            })->filter();
            // Shortlist around the requested time band, then verify exact duration and range below.
            // The nearest 60 airports alone can all be too close for a longer band.
            if($minimumBudget!==null && $budget!==null){
                $speeds=$tails->map(fn($tail)=>$range->profile($tail)['cruise_kts']??null)->filter();
                $target=max(0,(($budget+$minimumBudget)/2-$allowance-30)/60)*($speeds->median()?:0)/1.10;
                $nearby=$nearby->sortBy(fn($candidate)=>abs($candidate['distance']-$target));
            }else{
                $nearby=$nearby->sortBy('distance');
            }
            $nearby=$nearby->take(100);
            foreach($nearby as $candidate) {
                $to=$candidate['airport'];
                foreach($tails as $aircraft) {
                    $analysis=$range->analysis($aircraft,$from->id,$to->id);
                    if(!$analysis['allowed'] || !$analysis['minutes'] || $analysis['minutes']>1440 || ($budget!==null && $analysis['minutes']+$allowance>$budget)) continue;
                    if($minimumBudget!==null && $analysis['minutes']+$allowance<=$minimumBudget) continue;
                    if($runways->issues($aircraft,$from->id,$to->id,['landing'])) continue;
                    $review=$departures[$aircraft->id]['genericReview']?$departures[$aircraft->id]['message']:null;
                    $id='free-'.$from->id.'-'.$to->id;
                    $rows->push(['id'=>$id,'runwayReview'=>$review,'from'=>$from,'to'=>$to,'aircraft'=>$aircraft,'minutes'=>$analysis['minutes'],'totalMinutes'=>$analysis['minutes']+$allowance,'distance'=>$candidate['distance'],
                        'url'=>route('opensimdispatch.index',['dpt_airport_id'=>$from->id,'arr_airport_id'=>$to->id,'aircraft_id'=>$aircraft->id,'planning_minutes'=>$analysis['minutes']])]);
                    break;
                }
                if($rows->count()>=min(12,max(1,$limit))) return $rows;
            }
        }
        return $rows;
    }
}
