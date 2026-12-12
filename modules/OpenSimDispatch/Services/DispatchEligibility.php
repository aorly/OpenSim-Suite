<?php
namespace Modules\OpenSimDispatch\Services;
use App\Models\{Aircraft,Bid,SimBrief,User};
use App\Models\Enums\{UserState,AircraftState,AircraftStatus};
use Illuminate\Support\Facades\{DB,Schema};
use Illuminate\Validation\ValidationException;
class DispatchEligibility
{
    public function allowed(User $user): array
    {
        return app(\Modules\OpenSimCore\Services\PilotFleet::class)->allowed($user);
    }
    public function context(User $user):array
    {
        $busy=app(\Modules\OpenSimCore\Services\CurrentFlightService::class)->query();
        $jobs=Schema::hasTable('jetsgo_maintenance_jobs')?DB::table('jetsgo_maintenance_jobs')->whereNull('cancelled_at')->where(fn($q)=>$q->where('status','in_progress')->orWhere(fn($l)=>$l->where('status','legacy')->where('ends_at','>',now('UTC'))))->pluck('aircraft_id')->all():[];
        return ['allowed'=>$this->allowed($user),'pilot_flying'=>(clone $busy)->where('user_id',$user->id)->exists(),'flying'=>(clone $busy)->whereNotNull('aircraft_id')->pluck('aircraft_id')->all(),'booked'=>setting('bids.block_aircraft')?Bid::whereNotNull('aircraft_id')->pluck('aircraft_id')->all():[],'planned'=>setting('simbrief.block_aircraft')?SimBrief::whereNull('pirep_id')->whereNotNull('aircraft_id')->pluck('aircraft_id')->all():[],'maintenance'=>$jobs];
    }
    public function pilotReason(User $user,string $departure,?array $context=null):?string
    {
        if((int)$user->state!==UserState::ACTIVE)return 'Free-route dispatch is available to active pilots only.';
        if(setting('pilots.only_flights_from_current')&&$departure!==($user->curr_airport_id?:$user->home_airport_id))return 'Your station is '.($user->curr_airport_id?:$user->home_airport_id?:'not assigned').'. Use JumpSeat before departing from '.$departure.'.';
        $context??=$this->context($user);if($context['pilot_flying'])return 'Finish or cancel your current flight before starting another dispatch.';
        return null;
    }
    public function reason(User $user,Aircraft $aircraft,string $departure,?array $context=null):?string
    {
        $context??=$this->context($user);if($reason=$this->pilotReason($user,$departure,$context))return $reason;
        if(!in_array((int)$aircraft->subfleet_id,$context['allowed'],true))return 'Your current rank or type ratings do not allow this subfleet.';
        if(!$aircraft->subfleet||!$aircraft->subfleet->airline||!$aircraft->subfleet->airline->active)return 'The aircraft needs an active owning airline.';
        if(setting('pilots.restrict_to_company')&&(int)$aircraft->subfleet->airline_id!==(int)$user->airline_id)return 'Your company-aircraft restriction excludes this tail.';
        if($aircraft->status!==AircraftStatus::ACTIVE)return 'This aircraft is not active for dispatch.';
        if((int)$aircraft->state!==AircraftState::PARKED)return 'This aircraft is not parked.';
        if(setting('pireps.only_aircraft_at_dpt_airport')&&$aircraft->airport_id!==$departure)return 'This aircraft is at '.$aircraft->airport_id.', not '.$departure.'.';
        if(in_array($aircraft->id,$context['maintenance']))return 'This aircraft has an active maintenance work order.';
        if(in_array($aircraft->id,$context['flying']))return 'This aircraft is being used by an unfinished flight.';
        if(in_array($aircraft->id,$context['booked']))return 'This aircraft is already reserved.';
        if(in_array($aircraft->id,$context['planned']))return 'This aircraft is allocated to an unfiled briefing.';
        return null;
    }
    public function choices(User $user,string $departure)
    {
        $context=$this->context($user);
        return Aircraft::with('subfleet.airline')->whereIn('subfleet_id',$context['allowed'])->where('status',AircraftStatus::ACTIVE)->orderBy('registration')->get()->map(function($a)use($user,$departure,$context){$reason=$this->reason($user,$a,$departure,$context);return ['id'=>$a->id,'registration'=>$a->registration,'icao'=>$a->icao,'station'=>$a->airport_id,'subfleet'=>$a->subfleet->name,'available'=>$reason===null,'reason'=>$reason];})
            ->sortBy(function ($choice) use ($departure) {
                if (!$choice['available']) {
                    return 2;
                }

                return $choice['station'] === $departure ? 0 : 1;
            })->values();
    }
    public function assert(User $user,Aircraft $aircraft,string $departure):void{if($reason=$this->reason($user,$aircraft,$departure))throw ValidationException::withMessages(['aircraft_id'=>$reason]);}
}
