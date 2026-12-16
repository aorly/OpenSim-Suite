<?php
namespace Modules\OpenSimDeadhead\Services;
use App\Models\{User,Airport,Pirep};
use App\Models\Enums\{UserState,PirepState};
use Illuminate\Validation\ValidationException;
class JumpseatEligibility
{
    public function origin(User $pilot):?string{return $pilot->curr_airport_id ?: $pilot->home_airport_id;}
    public function reason(User $pilot,bool $lock=false):?string
    {
        if((int)$pilot->state!==UserState::ACTIVE)return 'JumpSeat travel is available to active pilots only.';
        if(!$this->origin($pilot)||!Airport::find($this->origin($pilot)))return 'Your current station must be a valid airport. Ask the airline team to correct it.';
        $active=app(\Modules\OpenSimCore\Services\CurrentFlightService::class)->query()->where('user_id',$pilot->id);
        if($lock)$active->lockForUpdate();
        if($active->get(['id'])->isNotEmpty())return 'Finish or cancel your in-progress or paused flight before travelling as a passenger.';
        return null;
    }
    public function assert(User $pilot,string $destination,bool $lock=false):Airport
    {
        if($reason=$this->reason($pilot,$lock))$this->fail($reason);
        $airport=Airport::find($destination) ?? app(\Modules\OpenSimCore\Services\CapabilityRegistry::class)
            ->resolve('flight.airports')?->lookup($destination);
        if(!$airport)$this->fail('Choose an airport from the current airport directory.');
        if($this->origin($pilot)===$destination)$this->fail('You are already at this airport.');
        return $airport;
    }
    private function fail(string $message):never{throw ValidationException::withMessages(['destination'=>$message]);}
}
