<?php

namespace Modules\OpenSimReposition\Services;

use App\Models\Aircraft;
use App\Models\Enums\AircraftState;
use App\Models\Enums\AircraftStatus;
use App\Models\User;

class TransferWidgetData
{
    public function __construct(private readonly TransferSchema $schema, private readonly TransferEligibility $eligibility) {}

    public function forPilot(?User $pilot): array
    {
        $data = ['transferChoices' => collect(), 'transferChoiceCount' => 0,
            'transferStation' => $pilot ? $this->eligibility->destination($pilot) : null,
            'transferWidgetMessage' => null];
        if (!$pilot || !$this->schema->ready()) {
            $data['transferWidgetMessage'] = 'Aircraft transfers are being prepared by the airline.';
            return $data;
        }
        if (!$this->schema->settings()['enabled']) {
            $data['transferWidgetMessage'] = 'Aircraft transfers are currently disabled by the airline.';
            return $data;
        }
        $context = $this->eligibility->context($pilot);
        if (!$context['destination_valid']) {
            $data['transferWidgetMessage'] = 'A valid current station is needed before requesting a transfer.';
            return $data;
        }
        $choices = Aircraft::with(['airport', 'subfleet.airline'])
            ->whereIn('subfleet_id', $context['allowed'])->where('status', AircraftStatus::ACTIVE)
            ->where('state', AircraftState::PARKED)->where('airport_id', '!=', $data['transferStation'])
            ->orderBy('registration')->get()
            ->filter(fn ($aircraft) => $this->eligibility->reason($pilot, $aircraft, $context) === null)->values();
        $data['transferChoiceCount'] = $choices->count();
        $data['transferChoices'] = $choices;
        if ($choices->isEmpty()) $data['transferWidgetMessage'] = 'No aircraft are currently available for transfer to your station.';
        return $data;
    }
}
