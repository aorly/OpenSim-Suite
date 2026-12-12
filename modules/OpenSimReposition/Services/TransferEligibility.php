<?php

namespace Modules\OpenSimReposition\Services;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Bid;
use App\Models\Enums\AircraftState;
use App\Models\Enums\AircraftStatus;
use App\Models\Enums\PirepState;
use App\Models\Enums\UserState;
use App\Models\Pirep;
use App\Models\SimBrief;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class TransferEligibility
{
    public function destination(User $pilot): ?string
    {
        return $pilot->curr_airport_id ?: $pilot->home_airport_id;
    }

    public function context(User $pilot): array
    {
        $allowed = app(\Modules\OpenSimCore\Services\PilotFleet::class)->allowed($pilot);
        $flying = app(\Modules\OpenSimCore\Services\CurrentFlightService::class)->query();
        $maintenance = [];
        if (Schema::hasTable('jetsgo_maintenance_jobs')) {
            $maintenance = DB::table('jetsgo_maintenance_jobs')->whereNull('cancelled_at')
                ->where(function ($query) {
                    $query->where('status', 'in_progress')->orWhere(function ($legacy) {
                        $legacy->where('status', 'legacy')->where('ends_at', '>', now('UTC'));
                    });
                })->pluck('aircraft_id')->all();
        }
        return [
            'destination_valid' => (bool) ($this->destination($pilot) && Airport::where('id', $this->destination($pilot))->exists()),
            'allowed' => $allowed,
            'booked' => Bid::whereNotNull('aircraft_id')->pluck('aircraft_id')->all(),
            'planned' => SimBrief::whereNotNull('aircraft_id')->whereNull('pirep_id')->pluck('aircraft_id')->all(),
            'flying' => (clone $flying)->whereNotNull('aircraft_id')->pluck('aircraft_id')->all(),
            'maintenance' => $maintenance,
        ];
    }

    public function reason(User $pilot, Aircraft $aircraft, ?array $context = null): ?string
    {
        if ((int) $pilot->state !== UserState::ACTIVE) return 'Aircraft transfers are available to active pilots only.';
        $context ??= $this->context($pilot);
        $destination = $this->destination($pilot);
        if (!$destination || !$context['destination_valid']) return 'Your current station must be a valid airport before requesting a transfer.';
        if (!$aircraft->airport_id || !$aircraft->airport) return 'This aircraft has no recorded current airport. Ask an administrator to correct its station.';
        if ($aircraft->airport_id === $destination) return 'This aircraft is already at your current station.';
        if ($aircraft->status !== AircraftStatus::ACTIVE) return 'This aircraft is not active. Maintenance, stored and retired aircraft cannot be transferred.';
        if ((int) $aircraft->state !== AircraftState::PARKED) return 'This aircraft is in use or airborne. It must be parked before transfer.';
        if (!$aircraft->subfleet || !$aircraft->subfleet->airline?->active) return 'The aircraft must belong to a subfleet with an owning airline.';
        if (!in_array((int) $aircraft->subfleet_id, $context['allowed'], true)) return 'Your rank or type rating does not allow this subfleet.';
        if (setting('flights.only_company_aircraft', false) && (int) $aircraft->subfleet->airline_id !== (int) $pilot->airline_id) return 'Company-aircraft restrictions do not allow you to transfer this airline’s aircraft.';
        if (in_array($aircraft->id, $context['booked'])) return 'This aircraft has an active booking. The booking must be resolved before transfer.';
        if (in_array($aircraft->id, $context['planned'])) return 'An unfiled SimBrief plan uses this aircraft. Resolve that plan before transfer.';
        if (in_array($aircraft->id, $context['flying'])) return 'An active or paused flight uses this aircraft. Resolve that flight before transfer.';
        if (in_array($aircraft->id, $context['maintenance'])) return 'This aircraft has an active maintenance work order and cannot be transferred.';
        return null;
    }

    public function assertEligible(User $pilot, Aircraft $aircraft): void
    {
        if ($reason = $this->reason($pilot, $aircraft)) {
            throw ValidationException::withMessages(['aircraft_id' => $reason]);
        }
    }
}
