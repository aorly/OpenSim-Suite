<?php
namespace Modules\OpenSimDispatch\Services;

use App\Models\{Aircraft,Airport,Pirep};
use App\Models\Enums\{AircraftState,AircraftStatus,PirepState};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Modules\OpenSimCore\Services\{AdventureService,StationData};
use Modules\OpenSimCharter\Services\CharterRangeService;
use Modules\OpenSimCharter\Models\CharterRequest;

final class FlightDiscovery
{
    // Compare the signed-in pilot's own reserved aircraft without releasing any hold.
    public static function held($pilot,string $station,array $allowed)
    {
        $bids=$pilot->bids()->whereHas('flight',fn($f)=>$f->where('dpt_airport_id',$station))->get();
        $ids=$bids->pluck('aircraft_id')->filter();
        $unassigned=$bids->whereNull('aircraft_id')->pluck('flight_id');
        if($unassigned->isNotEmpty()){
            $ids=$ids->merge(\App\Models\SimBrief::where('user_id',$pilot->id)->whereNull('pirep_id')
                ->whereIn('flight_id',$unassigned)->pluck('aircraft_id')->filter());
        }
        $held=Aircraft::with(['subfleet.fares','airline'])->whereIn('id',$ids)->whereIn('subfleet_id',$allowed)
            ->where('airport_id',$station)->where('status',AircraftStatus::ACTIVE)->where('state',AircraftState::PARKED)->get();
        $availability=AdventureService::availability($held);
        return $held->filter(fn($a)=>!empty($availability[$a->id]['available']));
    }

    public static function countries(string $search):array
    {
        $search=trim($search);
        $values=[$search];
        foreach(\App\Support\Countries::getSelectList() as $code=>$name){
            if(!strcasecmp($code,$search)||!strcasecmp($name,$search)){
                $values[]=strtoupper($code);
                $values[]=$name;
                break;
            }
        }
        return array_unique($values);
    }

    public static function priority(array $reasons,string $order,bool $empty):array
    {
        $why=implode(' ',$reasons);
        $new=str_contains($why,'not yet in your accepted');
        $leg=str_contains($why,'Event leg:')||str_contains($why,'positioning mission:');
        return [$empty,!str_contains($why,'Featured destination'),
            $order==='shortest'?0:($order==='events'?!$leg:!$new),
            $order==='shortest'?0:($order==='events'?!$new:!$leg)];
    }

    public function inspect(Request $request,AdventureService $service)
    {
        $input=$request->validate([
            'inspect'=>'required|alpha_num:ascii|max:8','from'=>'required|alpha_num:ascii|max:8',
            'mission'=>'nullable|integer|min:1','scheduled'=>'nullable|alpha_dash:ascii|max:64','tail'=>'nullable|integer|min:1',
        ]);
        $pilot=$request->user();
        $from=$input['from'];
        $to=$input['inspect'];
        $airport=Airport::findOrFail($to);
        abort_unless(Airport::whereKey($from)->exists(),404);
        $flight=empty($input['scheduled'])?null:$service->flights($pilot)
            ->where('dpt_airport_id',$from)->where('arr_airport_id',$to)->whereKey($input['scheduled'])->firstOrFail();
        $history=Pirep::where('user_id',$pilot->id)->where('state',PirepState::ACCEPTED)->where('arr_airport_id',$to);
        $returns=$service->flights($pilot,false)->where('dpt_airport_id',$to)->where('arr_airport_id',$from)
            ->orderBy('dpt_time')->limit(4)->get()->map(fn($f)=>trim($f->airline->code.' '.$f->flight_number).' · '.($f->dpt_time?substr($f->dpt_time,0,5).' UTC':'Flexible'));
        $runways=Cache::remember('os.discovery.runways.'.$to,900,fn()=>collect(StationData::directions($to))
            ->reject(fn($r)=>!empty($r['closed']))->map(function($r){
                $m=$r['length_m']??round(($r['length']??0)*.3048);
                return ($r['designator']??'?').($m?' · '.number_format($m).' m':'');
            })->take(12)->values()->all());
        $activities=[];
        if($service->moduleReady('OpenSimCharter',CharterRequest::class,'charter_requests','opensimcharter.show')){
            foreach(CharterRequest::open()->where('dpt_airport_id',$from)->where('arr_airport_id',$to)->limit(4)->get() as $mission)
                $activities[]=['title'=>$mission->title,'id'=>$mission->id];
        }
        $legs=[];
        if($service->moduleReady('OpenSimChallenges',\Modules\OpenSimChallenges\Events\Models\EventLeg::class,'event_legs','vaevents.show')){
            $legs=\Modules\OpenSimChallenges\Events\Models\EventLeg::with('event')->where('dpt_airport_id',$from)->where('arr_airport_id',$to)
                ->whereHas('event',fn($q)=>$q->active()->where('is_public',true))->limit(4)->get()->map(fn($l)=>$l->event->title);
        }
        $allowed=$service->allowedSubfleets($pilot);
        $fleet=Aircraft::with(['subfleet','airline'])->whereIn('subfleet_id',$allowed)
            ->where('status',AircraftStatus::ACTIVE)->where('state',AircraftState::PARKED)
            ->when(setting('bids.block_aircraft'),fn($q)=>$q->whereNotIn('id',\App\Models\Bid::whereNotNull('aircraft_id')->select('aircraft_id')))
            ->when(setting('simbrief.block_aircraft'),fn($q)=>$q->whereNotIn('id',\App\Models\SimBrief::whereNull('pirep_id')->whereNotNull('aircraft_id')->select('aircraft_id')))
            ->when($flight && $flight->subfleets->isNotEmpty(),fn($q)=>$q->whereIn('subfleet_id',$flight->subfleets->pluck('id')))
            ->when($flight && setting('flights.only_company_aircraft',false),fn($q)=>$q->whereHas('subfleet',fn($s)=>$s->where('airline_id',$flight->airline_id)))
            ->orderBy('registration')->get();
        $ready=AdventureService::availability($fleet);
        $fleet=$fleet->filter(fn($a)=>!empty($ready[$a->id]['available']));
        $other=$fleet->filter(fn($a)=>$a->airport_id && $a->airport_id!==$from)->groupBy('airport_id')
            ->map(fn($group)=>$group->map(fn($a)=>$a->registration.' · '.$a->icao)->values());
        $checks=[];$estimate=[];$stale=$planning=false;
        $mission=null;
        if(!empty($input['mission'])){
            abort_unless($service->moduleReady('OpenSimCharter',CharterRequest::class,'charter_requests','opensimcharter.show'),404);
            $mission=CharterRequest::open()->where('dpt_airport_id',$from)->where('arr_airport_id',$to)->whereKey($input['mission'])->firstOrFail();
            $input['tail']=$mission->aircraft_id;
            $estimate[]=(int)$mission->pax_count.' passengers · '.(int)$mission->cargo_kg.' kg cargo (contract)';
        }
        if(!empty($input['tail'])){
            $tail=$fleet->where('airport_id',$from)->firstWhere('id',(int)$input['tail']);
            if(!$mission && !$flight && $from===($pilot->curr_airport_id?:$pilot->home_airport_id)){
                $held=self::held($pilot,$from,$allowed)->firstWhere('id',(int)$input['tail']);
                if($held){$tail=$held;$planning=true;}
            }
            $stale=!$tail;
            if($tail && class_exists(CharterRangeService::class) && method_exists(FreeRouteRecommendations::class,"runwayChecks")){
                $range=app(CharterRangeService::class)->analysis($tail,$from,$to);
                $checks=app(FreeRouteRecommendations::class)->runwayChecks($tail,$from,$to);
                $known=isset($range['planning_nm'],$range['limit_nm']);
                $checks[]=['label'=>'Planning range','state'=>$known?($range['allowed']?'pass':'fail'):'review',
                    'message'=>$known?round($range['planning_nm']).' NM planned · '.round($range['limit_nm']).' NM limit':'Reference range unavailable'];
                if(!$mission && check_module('OpenSimLoadsheet') && class_exists(\Modules\OpenSimLoadsheet\Services\LoadSimulation::class)){
                    $load=app(\Modules\OpenSimLoadsheet\Services\LoadSimulation::class)
                        ->make($tail,(string)($flight?->flight_type??'C'),$flight,'preview-'.$from.'-'.$to);
                    $estimate[]=$load['tpaxfig'].' passengers · '.$load['kg'].' kg cargo (simulated)';
                }
                $sample=Pirep::where('aircraft_id',$tail->id)->where('state',PirepState::ACCEPTED)
                    ->where('dpt_airport_id',$from)->where('arr_airport_id',$to)->where('fuel_used','>',0)
                    ->latest('created_at')->limit(10)->get()->map(fn($p)=>(float)$p->getRawOriginal('fuel_used'));
                if($sample->isNotEmpty())$estimate[]='~'.round($sample->avg()).' '.config('phpvms.internal_units.fuel').' fuel used (last '.$sample->count().' on this route)';
            }
        }
        $metar=null;
        if(preg_match('/^[A-Z]{4}$/D',$to)){
            try{$metar=app(\App\Contracts\Metar::class)->metar($to);}catch(\Throwable){}
        }
        return response()->json(['zone'=>$airport->timezone,'visits'=>$history->count(),'returns'=>$returns,
            'runways'=>$runways,'metar'=>$metar,'activities'=>$activities,'legs'=>$legs,'other'=>$other,
            'checks'=>$checks,'estimate'=>$estimate,'stale'=>$stale,'planning'=>$planning,'aircraft'=>isset($tail)?$tail->registration:null])->header('Cache-Control','private, no-store');
    }
}
