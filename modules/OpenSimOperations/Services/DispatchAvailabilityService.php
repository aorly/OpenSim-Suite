<?php
namespace Modules\OpenSimOperations\Services;
use App\Models\Aircraft;
use App\Models\Enums\AircraftState;
use App\Models\Enums\AircraftStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
class DispatchAvailabilityService
{
    public function map($aircrafts): array
    {
        $jobs=collect();
        if (Schema::hasTable('jetsgo_maintenance_jobs')) {
            $jobs=DB::table('jetsgo_maintenance_jobs')->whereIn('aircraft_id',$aircrafts->pluck('id'))->whereNull('cancelled_at')->where(function ($q) {
                $q->where('status','in_progress')->orWhere(function ($q) { $q->where('status','legacy')->where('ends_at','>',now()); });
            })->orderByDesc('id')->get()->unique('aircraft_id')->keyBy('aircraft_id');
        }
        $result=[];
        foreach ($aircrafts as $aircraft) {
            $job=$jobs->get($aircraft->id); $maintenance=(bool)$job || $aircraft->status===AircraftStatus::MAINTENANCE;
            $available=!$maintenance && $aircraft->status===AircraftStatus::ACTIVE && $aircraft->state==AircraftState::PARKED;
            $returnAt=$job ? \Carbon\Carbon::parse($job->ends_at)->utc() : null;
            $returnLabel=$returnAt ? ($returnAt->isFuture() ? 'Expected return '.$returnAt->format('d M H:i').' UTC' : 'Service time elapsed; automatic release pending') : 'Return time not recorded';
            $reason=$maintenance ? $aircraft->registration.' is in maintenance. '.$returnLabel.'.' : ($aircraft->status!==AircraftStatus::ACTIVE ? $aircraft->registration.' is not active for dispatch.' : ($aircraft->state!=AircraftState::PARKED ? $aircraft->registration.' is not parked.' : 'Active and parked; checked again at reservation and dispatch.'));
            $result[$aircraft->id]=['available'=>$available,'maintenance'=>$maintenance,'reason'=>$reason,'return_label'=>$returnLabel,'return_at'=>$returnAt ? $returnAt->toIso8601String() : null];
        }
        return $result;
    }
    public function label(Aircraft $aircraft, array $state, bool $reserved, bool $allocated, bool $allowed, ?string $departure = null): string
    {
        if ($state['maintenance']) return 'Maintenance · '.$state['return_label'];
        if (!$state['available']) return $aircraft->status !== AircraftStatus::ACTIVE ? 'Not active for dispatch' : 'Not parked';
        if ($reserved) return 'Reserved';
        if ($allocated) return 'Allocated to a saved briefing';
        if (!$allowed) return 'Rank / type access required';
        if ($departure && $aircraft->airport_id !== $departure) return 'Parked at '.($aircraft->airport_id ?: 'an unrecorded station');
        return 'Parked at '.($aircraft->airport_id ?: 'an unrecorded station').' · no booking or saved briefing';
    }

    public function alternatives(\App\Models\User $user,\App\Models\Flight $flight,$excludeAircraftId=null)
    {
        $allowed=app(\App\Services\UserService::class)->getAllowableSubfleets($user)->pluck('id');
        $assigned=$flight->subfleets()->pluck('subfleets.id');
        if ($assigned->isEmpty() && setting('flights.only_company_aircraft',false)) {
            $assigned=\App\Models\Subfleet::where('airline_id',$flight->airline_id)->pluck('id');
            $ids=$allowed->intersect($assigned);
        } else { $ids=$assigned->isNotEmpty() ? $allowed->intersect($assigned) : $allowed; }
        if (setting('pilots.only_flights_from_current') && $flight->dpt_airport_id!==($user->curr_airport_id ?: $user->home_airport_id)) { return collect(); }
        $aircrafts=Aircraft::with('subfleet')->whereIn('subfleet_id',$ids)->where('status',AircraftStatus::ACTIVE)->where('state',AircraftState::PARKED)
            ->when($excludeAircraftId,function ($q) use ($excludeAircraftId) { $q->where('id','!=',$excludeAircraftId); })
            ->when(setting('pireps.only_aircraft_at_dpt_airport'),function ($q) use ($flight) { $q->where('airport_id',$flight->dpt_airport_id); })
            ->when(setting('bids.block_aircraft'),function ($q) { $q->whereDoesntHave('bid'); })
            ->when(setting('simbrief.block_aircraft'),function ($q) { $q->whereDoesntHave('simbriefs',function ($plans) { $plans->whereNull('pirep_id'); }); })
            ->orderBy('registration')->get();
        $state=$this->map($aircrafts);
        return $aircrafts->filter(function ($ac) use ($state) { return $state[$ac->id]['available']; })->values();
    }

    public function assertAvailable(Aircraft $aircraft): void
    {
        $status=$this->map(collect([$aircraft]))[$aircraft->id];
        if (!$status['available']) { throw ValidationException::withMessages(['aircraft_id'=>$status['reason']]); }
    }
}
