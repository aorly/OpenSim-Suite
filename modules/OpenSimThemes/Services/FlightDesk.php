<?php
namespace Modules\OpenSimThemes\Services;

use App\Models\{Aircraft,Flight,SimBrief,User};
use Illuminate\Support\Facades\DB;
use Modules\OpenSimCore\Services\{CapabilityRegistry,CurrentFlightService,FlightAvailability,OperatingCalendar,PilotBookings,PilotTools};

final class FlightDesk
{
    public function __construct(private CapabilityRegistry $registry) {}

    public function groups(): array
    {
        $groups = class_exists(PilotTools::class) ? app(PilotTools::class)->groups() : [];
        if (app('router')->has('opensimhangar.index')) {
            $groups['Prepare and travel']['opensimhangar.index'] = ['Fleet','airplane-engines'];
        }
        foreach (['opensimthemes.career'=>['Pilot career','award'],'opensimthemes.statistics'=>['Airline statistics','bar-chart']] as $name=>$tool) {
            if (app('router')->has($name)) $groups['My flying'][$name]=$tool;
        }
        return $groups;
    }

    public function planning(): array
    {
        $routes=app('router')->has('frontend.simbrief.generate') && app('router')->has('frontend.simbrief.briefing')
            && app('router')->has('frontend.simbrief.prefile');
        $key=!empty(setting('simbrief.api_key'));
        return ['configured'=>$routes && $key,'routes'=>$routes,'key'=>$key,'bids'=>(bool)setting('simbrief.only_bids')];
    }

    // One missing optional schema must not take the entire pilot dashboard offline.
    private function read(callable $query)
    {
        try {
            return $query();
        } catch (\Throwable $error) {
            report($error);
            return null;
        }
    }

    public function summary(User $user, ?string $station, $last, ?array $enabled=null): array
    {
        $id=(int)$user->id;
        $now=now('UTC');
        $data=[];
        $sources=[
            'pilot.points'=>fn()=>DB::table('jetsgo_pilot_points')->where('user_id',$id)->whereNull('revoked_at')->sum('points'),
            'pilot.assignments'=>fn()=>DB::table('jetsgo_assignments')->where('user_id',$id)->where('period',$now->format('Y-m-01'))
                ->where('status','assigned')->where('ends_at','>',$now)->orderBy('slot')->limit(3)->get(['flight_ident','departure','arrival','ends_at']),
            'pilot.challenges'=>fn()=>DB::table('event_challenges')->where('is_public',true)->where('event_challenges.status','active')
                ->leftJoin('event_registrations as reg',fn($join)=>$join->on('reg.event_id','=','event_challenges.id')->where('reg.user_id',$id))
                ->leftJoin('event_legs as upcoming',fn($join)=>$join->on('upcoming.event_id','=','event_challenges.id')
                    ->on('upcoming.leg_number','=',DB::raw('COALESCE('.DB::connection()->getQueryGrammar()->wrap('reg.legs_completed_count').',0) + 1')))
                ->where('end_date','>=',$now)->orderByDesc('reg.id')->orderBy('start_date')->limit(3)
                ->get(['event_challenges.id','event_challenges.title','upcoming.dpt_airport_id','upcoming.arr_airport_id','start_date','end_date','banner_url','badge_image_url','reg.progress_percent']),
            'crew.pairing'=>fn()=>\Modules\OpenSimCrewlink\Models\SharedCockpitListing::upcoming()->where('status','open')
                ->where('departure_time','>=',$now)->orderBy('departure_time')->limit(2)->get(),
            'charter.missions'=>fn()=>\Modules\OpenSimCharter\Models\CharterRequest::with('aircraft')
                ->where(fn($q)=>$q->where(fn($mine)=>$mine->where('accepted_by_user_id',$id)->whereIn('status',['accepted','flying']))
                    ->orWhere(fn($open)=>$open->open()->when($station,fn($s)=>$s->where('dpt_airport_id',$station))))
                ->orderByRaw("case when status = 'open' then 1 else 0 end")->orderBy('expires_at')->limit(3)->get(),
            'flight.telemetry'=>fn()=>$last && (int)$last->user_id===$id &&
                \Modules\OpenSimAcars\Models\AcarsFlightTelemetry::where('pirep_id',$last->id)->where('user_id',$id)->exists(),
        ];
        foreach ($sources as $capability=>$query) {
            if ($enabled!==null && !in_array($capability,$enabled,true)) continue;
            if ($this->registry->resolve($capability)) $data[$capability]=$this->read($query);
        }
        return $data;
    }

    public function current(User $user): ?array
    {
        return $this->read(function () use ($user) {
            $active=app(CurrentFlightService::class)->query()->where('user_id',$user->id)->latest('updated_at')->first();
            if ($active) {
                return ['leg'=>$active,'status'=>$active->state===\App\Models\Enums\PirepState::PAUSED?'Paused':'Tracking','url'=>route('frontend.livemap.index'),'action'=>'Live map'];
            }
            $bid=app(PilotBookings::class)->available($user->id)->first();
            if (!$bid || !$bid->flight) return null;
            $flight=$bid->flight;
            return $this->bookingState($user,$flight,$bid);
        });
    }

    public function forFlight(User $user, Flight $flight): ?array
    {
        return $this->read(function () use ($user,$flight) {
            $bid=app(PilotBookings::class)->available($user->id)->firstWhere('flight_id',$flight->id);
            return $this->bookingState($user,$flight,$bid)+['bid'=>$bid?->id];
        });
    }

    private function bookingState(User $user,Flight $flight,$bid): array
    {
        $state=['leg'=>$flight,'status'=>$bid?'Booked':'Unbooked','url'=>route('frontend.flights.show',$flight->id),'action'=>'Review flight'];
        $station=$user->curr_airport_id ?: $user->home_airport_id;
        if ($station && $station!==$flight->dpt_airport_id) {
            $state['note']='Departure differs from your station.';
            if ($this->registry->resolve('travel.pilot') && app('router')->has('opensimdeadhead.index')) {
                $state['url']=route('opensimdeadhead.index',['destination'=>$flight->dpt_airport_id]);
                $state['action']='Review jumpseat';
            }
            return $state;
        }
        $state['note']=$bid?->aircraft?->registration ?: 'Aircraft to select';
        if (!$bid) {
            $reason=app(OperatingCalendar::class)->reasonForPilot($flight,$user);
            $state['note']=$reason ?: 'No reservation for this flight';
            if ($this->planning()['bids'] || $reason) return $state;
        }
        if (!$this->planning()['configured']) return $state;
        $plan=SimBrief::where('flight_id',$flight->id)->where('user_id',$user->id)
            ->whereNull('pirep_id')->latest()->first(['id','created_at','aircraft_id']);
        if ($plan) {
            $state['url']=route('frontend.simbrief.briefing',$plan->id);
            $matches=!$bid?->aircraft_id || (int)$bid?->aircraft_id===(int)$plan->aircraft_id;
            $recent=$plan->created_at && $bid?->created_at && $plan->created_at->gte($bid->created_at);
            $state['action']=($matches && $recent) ? 'Open briefing' : 'Review saved briefing';
            if (!$matches) $state['note'].=' · Plan uses another aircraft';
            if ($bid && !$recent) $state['note'].=' · Plan predates this booking or has no timestamp';
            if ($plan->created_at) $state['note'].=' · Saved '.$plan->created_at->utc()->format('d M H:i').' UTC';
        } else {
            $state['url']=route('frontend.simbrief.generate',array_filter(['flight_id'=>$flight->id,'aircraft_id'=>$bid?->aircraft_id]));
            $state['action']='Prepare SimBrief';
        }
        return $state;
    }

    public function atAirport(User $user, string $station): ?array
    {
        if (!$this->registry->resolve('fleet.registry')) return null;
        return $this->read(function () use ($user,$station) {
            $availability=app(FlightAvailability::class);
            $context=$availability->context($user);
            $fleet=Aircraft::with('subfleet.airline')->where('airport_id',$station)
                ->whereIn('subfleet_id',$context['allowed'])->orderBy('registration')->get();
            return $fleet->map(fn($tail)=>[
                'tail'=>$tail,
                'reason'=>$availability->reason($user,$tail,$station,$context),
            ])->all();
        });
    }

    public function departures(User $user, ?string $station): ?array
    {
        if (!$station) return ['bands'=>[]];
        return $this->read(function () use ($user,$station) {
            $availability=app(FlightAvailability::class);
            $context=$availability->context($user);
            $fleet=Aircraft::with('subfleet.airline')->where('airport_id',$station)
                ->whereIn('subfleet_id',$context['allowed'])->get();
            $blocked=[];
            $local=$fleet->filter(function ($aircraft) use ($availability,$user,$station,$context,&$blocked) {
                $reason=$availability->reason($user,$aircraft,$station,$context);
                if ($reason) $blocked[$reason]=true;
                return $reason===null;
            });
            if ($local->isEmpty()) {
                $notice=count($blocked)===1 ? array_key_first($blocked) : 'No eligible aircraft available at this station.';
                if ($fleet->count()===1) $notice=$fleet->first()->registration.' · '.$notice;
                return ['bands'=>[],'notice'=>$notice];
            }
            $ids=$local->pluck('subfleet_id')->unique();
            $base=app(OperatingCalendar::class)->apply(Flight::query())->whereNull('user_id')->whereNull('owner_type')
                ->whereHas('airline',fn($a)=>$a->where('active',true))
                ->when(setting('pilots.restrict_to_company'),fn($q)=>$q->where('airline_id',$user->airline_id))
                ->where(fn($q)=>$q->doesntHave('subfleets')->orWhereHas('subfleets',fn($s)=>$s->whereIn('subfleets.id',$ids)))
                ->with(['airline','subfleets','dpt_airport','arr_airport'])->orderBy('flight_time')->orderBy('id');
            $choices=[];
            // Each time band includes 30 minutes for preparation and arrival.
            foreach ([90=>[1,60],180=>[61,150],300=>[151,270]] as $band=>$bounds) {
                $routes=(clone $base)->where('dpt_airport_id',$station)->whereBetween('flight_time',$bounds)->limit(60)->get()->unique('arr_airport_id')->take(6);
                foreach ($routes as $flight) {
                    $tails=$flight->subfleets->isEmpty() ? $local : $local->whereIn('subfleet_id',$flight->subfleets->pluck('id'));
                    if ($flight->subfleets->isEmpty() && setting('flights.only_company_aircraft',false)) {
                        $tails=$tails->filter(fn($a)=>(int)$a->subfleet->airline_id===(int)$flight->airline_id);
                    }
                    if ($tails->isEmpty()) continue;
                    $choices[$band][]=['flight'=>$flight,'types'=>$tails->pluck('icao')->filter()->unique()->take(3)->implode(' · ')];
                }
            }
            // Reverse published inbound sectors only as labelled planning ideas.
            if ($this->registry->resolve('flight.dispatch') && app('router')->has('opensimdispatch.index')) {
                $schema=app(\Modules\OpenSimDispatch\Services\DispatchSchema::class);
                $enabled=$this->read(fn()=>$schema->ready() && $schema->policy()['enabled']);
                if ($enabled) {
                    $inbound=$this->read(fn()=>(clone $base)->where('arr_airport_id',$station)
                        ->where('dpt_airport_id','!=',$station)->whereBetween('flight_time',[1,270])
                        ->limit(100)->get()->unique('dpt_airport_id'));
                    $ideas=[];
                    foreach ($inbound??[] as $flight) {
                        $band=$flight->flight_time<=60 ? 90 : ($flight->flight_time<=150 ? 180 : 300);
                        if (!empty($choices[$band]) || count($ideas[$band]??[])>=4) continue;
                        $ideas[$band][]=['flight'=>$flight,'suggestion'=>true];
                    }
                    $choices+=$ideas;
                }
            }
            ksort($choices);
            return ['bands'=>$choices,'notice'=>null];
        });
    }
}
