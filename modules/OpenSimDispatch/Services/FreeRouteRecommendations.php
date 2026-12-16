<?php
namespace Modules\OpenSimDispatch\Services;

use App\Models\{Airport,Flight,User};
use Illuminate\Support\Collection;
use Modules\OpenSimDispatch\Services\{DispatchAirports,DispatchEligibility,DispatchSchema};
use Modules\OpenSimCharter\Services\{CharterRangeService,CharterRunwayService};

class FreeRouteRecommendations
{
    public function suggest(User $user,Collection $fleet,array $filters,?int $budget,int $allowance,?int $minimumBudget=null,int $limit=6):Collection
    {
        $empty=collect();
        if($budget!==null && $budget<=$allowance) return $empty;
        if(!check_module('OpenSimCharter') || !class_exists(CharterRangeService::class) || !class_exists(CharterRunwayService::class)) return $empty;
        $schema=app(DispatchSchema::class);
        if(!$schema->ready() || !$schema->policy()['enabled']) return $empty;
        // A flight number or callsign search must not silently become a different operation.
        if(!empty($filters['flight_number']) || !empty($filters['callsign']) || !empty($filters['flight_type'])) return $empty;
        $eligibility=app(DispatchEligibility::class);$context=$eligibility->context($user);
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
        $destinations=$destinations->orderBy('id')->get(['id','icao','iata','name','location','region','country','lat','lon']);
        $distance=app(DispatchAirports::class);$range=app(CharterRangeService::class);$runways=app(CharterRunwayService::class);$rows=collect();
        foreach($origins->orderBy('id')->limit(3)->get() as $from) {
            $tails=$fleet->where('airport_id',$from->id)->filter(fn($a)=>$eligibility->reason($user,$a,$from->id,$context)===null)->unique('icao');
            if($tails->isEmpty()) continue;
            $scheduled=Flight::where('dpt_airport_id',$from->id)->where('active',true)->where('visible',true)->pluck('arr_airport_id');
            $nearby=$destinations->filter(fn($to)=>$to->id!==$from->id && !$scheduled->contains($to->id))->map(function($to)use($distance,$from){
                try{return ['airport'=>$to,'distance'=>$distance->distance($from,$to)];}catch(\Illuminate\Validation\ValidationException $e){return null;}
            })->filter()->sortBy('distance')->take(60);
            // Bound runway screening to nearby registered airports; this is a shortlist, not a full route search.
            foreach($nearby as $candidate) {
                $to=$candidate['airport'];
                foreach($tails as $aircraft) {
                    $analysis=$range->analysis($aircraft,$from->id,$to->id);
                    if(!$analysis['allowed'] || !$analysis['minutes'] || $analysis['minutes']>1440 || ($budget!==null && $analysis['minutes']+$allowance>$budget)) continue;
                    if($minimumBudget!==null && $analysis['minutes']+$allowance<=$minimumBudget) continue;
                    if($runways->issues($aircraft,$from->id,$to->id)) continue;
                    $id='free-'.$from->id.'-'.$to->id;
                    $rows->push(['id'=>$id,'from'=>$from,'to'=>$to,'aircraft'=>$aircraft,'minutes'=>$analysis['minutes'],'totalMinutes'=>$analysis['minutes']+$allowance,'distance'=>$candidate['distance'],
                        'url'=>route('opensimdispatch.index',['dpt_airport_id'=>$from->id,'arr_airport_id'=>$to->id,'aircraft_id'=>$aircraft->id,'planning_minutes'=>$analysis['minutes']])]);
                    break;
                }
                if($rows->count()>=min(12,max(1,$limit))) return $rows;
            }
        }
        return $rows;
    }
}
