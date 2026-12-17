<?php
namespace Modules\OpenSimDispatch\Services;

use App\Models\{Aircraft, Airport, Bid, Flight, Pirep, SimBrief, User};
use App\Models\Enums\{AircraftState, AircraftStatus, PirepState};
use Illuminate\Http\Request;
use Modules\OpenSimCore\Services\AdventureService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\{DB, Schema};

class TimeFlightFinder
{
    public const KEYS = ['country','operation','minutes','allowance','departure','q','aircraft','include_unavailable','dep_icao','arr_icao','subfleet_id','airline_id','flight_number','callsign','flight_type','icao_type','all_airports','region'];

    public function find(User $user, Request $request, AdventureService $adventure, bool $remember = true): array
    {
        $explore=$request->is('explore');
        $studio=\Modules\OpenSimThemes\Services\PilotStudio::class;
        $options=$explore && class_exists($studio) && method_exists($studio,'discovery')
            ? app($studio)->discovery($remember?'classic':'react') : [];
        $sessionKey = 'jetsgo.time-finder.'.$user->id;
        if ($remember && $request->boolean('clear_filters')) $request->session()->forget($sessionKey);
        if ($request->hasAny(['available_hours','available_minutes'])) {
            $parts=$request->validate(['available_hours'=>'nullable|integer|min:0|max:24','available_minutes'=>'nullable|integer|min:0|max:59']);
            $hasTime=$request->filled('available_hours') || $request->filled('available_minutes');
            $request->merge(['minutes'=>$hasTime ? (int)($parts['available_hours']??0)*60+(int)($parts['available_minutes']??0) : '']);
        }
        if ($request->filled('hours') && !$request->has('minutes')) {
            $request->validate(['hours'=>'required|in:2,5,10']);
            $request->merge(['minutes'=>(int)$request->input('hours')*60,'allowance'=>0]);
        }
        if ($remember && !$request->hasAny(self::KEYS) && !$request->boolean('clear_filters')) $request->merge($request->session()->get($sessionKey, []));
        $request->validate([
            'operation'=>'nullable|in:auto,scheduled,free',
            'country'=>'nullable|string|max:60',
            'minutes'=>'nullable|integer|min:15|max:1440','allowance'=>'nullable|integer|min:0|max:180',
            'departure'=>'nullable|string|max:100','q'=>'nullable|string|max:100','aircraft'=>'nullable|string|max:20',
            'include_unavailable'=>'nullable|boolean','display'=>'nullable|in:list,map',
        ] + array_fill_keys(array_diff(self::KEYS,['country','operation','minutes','allowance','departure','q','aircraft','include_unavailable']), 'nullable|string|max:100'));
        $station = $user->curr_airport_id ?: $user->home_airport_id;
        $filters = array_merge(['minutes'=>90,'allowance'=>30,'departure'=>$station,'q'=>'','aircraft'=>'','include_unavailable'=>0],$request->only(self::KEYS));
        if (!$request->has('departure') && $request->filled('dep_icao')) $filters['departure']=$request->input('dep_icao');
        if (!$request->has('q') && $request->filled('arr_icao')) $filters['q']=$request->input('arr_icao');
        if ($request->boolean('all_airports') && !$request->has('departure')) $filters['departure']='';
        if ($remember) $request->session()->put($sessionKey,$filters);
        $display=$request->input('display','list');
        if ($filters['minutes']===null) $filters['minutes']='';
        $budget = $filters['minutes'] === '' || $filters['minutes'] === null ? null : (int)$filters['minutes'];
        $allowance = (int)$filters['allowance'];
        $bandedPreview = $request->boolean('time_band') && $request->boolean('preview_data') && $request->expectsJson()
            && $request->input('view', 'recommendations') === 'recommendations';
        $minimumBudget = $bandedPreview ? match ($budget) { 180 => 90, 300 => 180, default => null } : null;
        if($explore)$filters['_excluded']=$options['excluded']??[];
        $allowed = $adventure->allowedSubfleets($user);
        $aircraftQuery=Aircraft::with(['subfleet','airline'])->whereIn('subfleet_id',$allowed)->where('status',AircraftStatus::ACTIVE)->where('state',AircraftState::PARKED);
        if(setting('bids.block_aircraft')) $aircraftQuery->whereNotIn('id',Bid::whereNotNull('aircraft_id')->select('aircraft_id'));
        if(setting('simbrief.block_aircraft')) $aircraftQuery->whereNotIn('id',SimBrief::whereNull('pirep_id')->whereNotNull('aircraft_id')->select('aircraft_id'));
        $fleet=$aircraftQuery->orderBy('registration')->get();
        $availability=AdventureService::availability($fleet);
        $fleet=$fleet->filter(fn($a)=>!empty($availability[$a->id]['available']));
        $types=Aircraft::whereIn('subfleet_id',$allowed)->where('status',AircraftStatus::ACTIVE)->whereNotNull('icao')->distinct()->orderBy('icao')->pluck('icao');
        $query=$adventure->flights($user,false);
        if(setting('pilots.only_flights_from_current')) $query->where('dpt_airport_id',$station ?: '__unassigned__');
        $this->constrainRoute($query, $filters, $budget, $allowance, $minimumBudget);
        foreach(['flight_number','callsign','flight_type','airline_id'] as $key) if(!empty($filters[$key])) $query->where($key,$filters[$key]);
        if(!empty($filters['subfleet_id'])) $query->whereHas('subfleets',fn($q)=>$q->where('subfleets.id',$filters['subfleet_id']));
        $type=$filters['aircraft'] ?: ($filters['icao_type'] ?? '');
        if($type && !$types->contains($type)) $query->whereRaw('1 = 0');
        if($type) $query->where(function($q)use($allowed,$type){$q->whereHas('subfleets.aircraft',fn($a)=>$a->whereIn('subfleet_id',$allowed)->where('icao',$type))->orWhereDoesntHave('subfleets');});
        if(($filters['operation']??'')==='free')$query->whereRaw('1=0');
        if(!empty($filters['_excluded']))$query->whereNotIn('arr_airport_id',$filters['_excluded']);
        if(!empty($filters['country']))$query->whereHas('arr_airport',fn($q)=>$q->whereIn('country',FlightDiscovery::countries($filters['country'])));
        $candidates=$query->orderBy('flight_time')->orderBy('flight_number')->orderBy('id')->get();
        $visited=Pirep::where('user_id',$user->id)->where('state',PirepState::ACCEPTED)->get(['dpt_airport_id','arr_airport_id']);
        $visitedIds=$visited->pluck('dpt_airport_id')->merge($visited->pluck('arr_airport_id'))->unique()->all();
        $events=collect();
        if($adventure->moduleReady('OpenSimChallenges',\Modules\OpenSimChallenges\Events\Models\EventLeg::class,'event_legs','vaevents.show')) {
            $events=\Modules\OpenSimChallenges\Events\Models\EventLeg::with('event')->whereIn('dpt_airport_id',$candidates->pluck('dpt_airport_id')->unique())->whereIn('arr_airport_id',$candidates->pluck('arr_airport_id')->unique())->whereHas('event',fn($q)=>$q->active()->where('is_public',true))->get()->groupBy(fn($leg)=>$leg->dpt_airport_id.'|'.$leg->arr_airport_id);
        }
        $missions=Schema::hasTable('disposable_missions') ? DB::table('disposable_missions')->where('user_id',$user->id)->where('mission_type',2)->whereNull('pirep_id')->where('mission_year',now('UTC')->year)->where('mission_month',now('UTC')->month)->where(fn($q)=>$q->whereNull('mission_valid')->orWhere('mission_valid','>=',now('UTC')))->get() : collect();
        $rows=$candidates->map(function($flight)use($fleet,$type,$filters,$visitedIds,$events,$missions,$allowance){
            $assigned=$flight->subfleets->pluck('id')->all();
            $matching=$fleet->filter(fn($a)=>$this->aircraftMatches($a,$flight,$assigned,$type,(bool)setting('flights.only_company_aircraft',false)))->values();
            if(!$filters['include_unavailable'] && $matching->isEmpty()) return null;
            $route=$flight->dpt_airport_id.'|'.$flight->arr_airport_id;
            $reasons=['Operates today (UTC)'];
            if($matching->isNotEmpty()) $reasons[]=$matching->count().' eligible '.($matching->count()===1?'aircraft':'aircraft').' available at '.$flight->dpt_airport_id;
            else $reasons[]='No eligible parked aircraft available at departure';
            if(!in_array($flight->arr_airport_id,$visitedIds,true)) $reasons[]='Airport not yet in your accepted-flight history';
            $leg=$events->get($route,collect())->first();
            if($leg) $reasons[]='Event leg: '.$leg->event->title.' (registration and event rules apply)';
            $mission=$missions->first(fn($m)=>$m->dpt_airport_id===$flight->dpt_airport_id && $m->arr_airport_id===$flight->arr_airport_id && $matching->contains('id',$m->aircraft_id));
            if($mission) $reasons[]='Your open maintenance positioning mission: '.$matching->firstWhere('id',$mission->aircraft_id)->registration;
            return ['flight'=>$flight,'aircraft'=>$matching,'reasons'=>$reasons,'totalMinutes'=>$flight->flight_time>0?(int)$flight->flight_time+$allowance:null];
        })->filter()->values();
        $suggestions=collect();
        if($explore){
            $rows=$rows->map(function($row)use($options){
                if(in_array($row['flight']->arr_airport_id,$options['featured']??[],true))$row['reasons'][]='Featured destination';
                return $row;
            })->sortBy(fn($row)=>FlightDiscovery::priority($row['reasons'],$options['sort']??'discover',$row['aircraft']->isEmpty()))->values();
        }
        if(($filters['operation']??'')!=='scheduled' && $rows->isEmpty() && $adventure->moduleReady('OpenSimDispatch',\Modules\OpenSimDispatch\Services\DispatchEligibility::class,'jetsgo_dispatches','opensimdispatch.index')) {
            $suggestions=app(FreeRouteRecommendations::class)->suggest($user,$fleet,$filters,$budget,$allowance,$minimumBudget,$bandedPreview ? 12 : 6);
        }
        if($explore && $station && $rows->isEmpty() && $suggestions->isEmpty() && ($filters['operation']??'')!=='scheduled'
            && $adventure->moduleReady('OpenSimDispatch',DispatchEligibility::class,'jetsgo_dispatches','opensimdispatch.index')){
            $held=FlightDiscovery::held($user,$station,$allowed);
            if($held->isNotEmpty())$suggestions=app(FreeRouteRecommendations::class)->alternatives($user,$held,$filters,$budget,$allowance,$minimumBudget);
        }
        unset($filters['_excluded']);
        if($explore)$suggestions=$suggestions->sortBy(fn($row)=>[
            !in_array($row['to']->id,$options['featured']??[],true),
            ($options['sort']??'')==='shortest'?$row['minutes']:in_array($row['to']->id,$visitedIds,true)
        ])->values();
        $page=max(1,(int)$request->input('page',1));$perPage=$bandedPreview ? 48 : 24;
        $results=new LengthAwarePaginator($rows->slice(($page-1)*$perPage,$perPage)->values(),$rows->count(),$perPage,$page,['path'=>$request->url(),'query'=>array_merge($filters,['view'=>$request->input('view','recommendations'),'display'=>$display])]);
        $mapRows=$results->getCollection()->map(fn($row)=>['id'=>(string)$row['flight']->id,'departure'=>$row['flight']->dpt_airport_id,'arrival'=>$row['flight']->arr_airport_id,'from'=>[$row['flight']->dpt_airport->lat,$row['flight']->dpt_airport->lon],'to'=>[$row['flight']->arr_airport->lat,$row['flight']->arr_airport->lon],'label'=>optional($row['flight']->airline)->code.' '.$row['flight']->flight_number,'url'=>route('frontend.flights.show',[$row['flight']->id]),'reasons'=>$row['reasons']])->values();
        if($suggestions->isNotEmpty()) $mapRows=$suggestions->map(fn($row)=>['id'=>$row['id'],'kind'=>'free','departure'=>$row['from']->id,'arrival'=>$row['to']->id,'from'=>[$row['from']->lat,$row['from']->lon],'to'=>[$row['to']->lat,$row['to']->lon],'label'=>'Free route · estimated','url'=>$row['url'],'reasons'=>['Unscheduled suggestion','Estimated '.$row['minutes'].' min flying time','Confirm performance and fuel in SimBrief']])->values();
        if($explore){
            $choices=$suggestions->isNotEmpty()?$suggestions:$results->getCollection();
            $photos = class_exists(\Modules\OpenSimHangar\Services\AircraftPhotoService::class)
                ? app(\Modules\OpenSimHangar\Services\AircraftPhotoService::class) : null;
            $mapRows=$mapRows->map(function($row,$i)use($choices,$options,$visitedIds,$station,$photos){
                $choice=$choices->values()[$i];
                $free=isset($choice['to']);
                $airport=$free?$choice['to']:$choice['flight']->arr_airport;
                $tails=$free?collect([$choice['aircraft']]):$choice['aircraft'];
                if(!empty($choice['planningOnly'])){
                    $row['planningOnly']=true;
                    $row['label']='Reserved aircraft · planning only';
                    array_unshift($row['reasons'],'Planning only · aircraft reserved on your existing flight');
                }
                if($free){
                    if(!in_array($airport->id,$visitedIds,true))$row['reasons'][]='New airport';
                    if(!empty($choice['runwayReview']))$row['reasons'][]=$choice['runwayReview'];
                }
                return $row+[
                    'airportName'=>$airport->location?:$airport->name,
                    'country'=>$airport->country,'station'=>$station,'density'=>$options['density']??'cards',
                    'photo'=>isset($options['photos'])?($options['photos'][$airport->id]??''):null,
                    'duration'=>$free?$choice['minutes']:$choice['flight']->flight_time,
                    'tails'=>$tails->map(fn($t)=>['id'=>$t->id,'label'=>$t->registration.' · '.$t->icao,'image'=>$photos?->url($t)])->values(),
                ];
            });
        }
        return compact('results','suggestions','filters','station','types','display','budget','allowance','mapRows','minimumBudget');
    }

    public function airportSearch($query,string $term): void
    {
        $term=trim($term);
        $query->where(function($q)use($term){foreach(['id','icao','iata','name','location'] as $column) $q->orWhere($column,'like','%'.$term.'%');});
    }

    public function constrainRoute($query, array $filters, ?int $budget, int $allowance, ?int $minimumBudget = null)
    {
        if (trim((string) ($filters['departure'] ?? '')) !== '') $query->whereHas('dpt_airport', fn ($q) => $this->airportSearch($q, $filters['departure']));
        if (trim((string) ($filters['q'] ?? '')) !== '') $query->whereHas('arr_airport', fn ($q) => $this->airportSearch($q, $filters['q']));
        if ($budget !== null) $query->where('flight_time', '>', 0)->where('flight_time', '<=', max(0, $budget - $allowance));
        if ($minimumBudget !== null) $query->where('flight_time', '>', max(0, $minimumBudget - $allowance));
        if (!empty($filters['region'])) $query->whereHas('arr_airport', fn ($q) => $q->where('region', $filters['region']));
        return $query;
    }

    public function aircraftMatches($aircraft,$flight,array $assigned,string $type,bool $company): bool
    {
        return $aircraft->airport_id===$flight->dpt_airport_id && (!$type || strcasecmp((string)$aircraft->icao,$type)===0)
            && (!$assigned || in_array($aircraft->subfleet_id,$assigned))
            && (!$company || (int)optional($aircraft->airline)->id===(int)$flight->airline_id);
    }
}
