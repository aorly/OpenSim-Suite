<?php

namespace Modules\OpenSimCharter\Services;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Enums\AircraftStatus;
use App\Models\Enums\FareType;
use App\Services\FareService;
use App\Support\Units\Mass;

class CharterValidationService
{
    public static function limits(Aircraft $aircraft): array
    {
        $aircraft->loadMissing('subfleet.fares');
        $subfleet = $aircraft->subfleet;
        $seats = null; $cargoFare = null;
        if ($subfleet) {
            foreach ($subfleet->fares as $original) {
                if (!$original->active) continue;
                $fare = clone $original;
                $fare->capacity = $original->pivot->capacity ?? $original->capacity;
                if ((int) $fare->type === FareType::PASSENGER) { $seats = ($seats ?? 0) + max(0, (int) $fare->capacity); }
                if ((int) $fare->type === FareType::CARGO) { $cargoFare = ($cargoFare ?? 0) + max(0, (float) $fare->capacity); }
            }
        }
        $configured = app(\Modules\OpenSimCore\Services\CapabilityRegistry::class)->resolve('fleet.registry')?->seats($aircraft->id);
        if ($configured !== null && $seats !== null) $seats = min($configured,$seats);
        // Stock private bookings allocate cargo through active fares in internal mass units.
        $cargoFare ??= 0;
        $unit = config('phpvms.internal_units.mass', 'lbs');
        $cargo = $subfleet && $subfleet->cargo_capacity !== null ? (float) $subfleet->cargo_capacity : null;
        $cargoLimits = array_filter([$cargo, $cargoFare], function ($value) { return $value !== null && $value > 0; });
        $cargoRaw = $cargoFare <= 0 ? 0 : ($cargoLimits ? min($cargoLimits) : (($cargo === 0.0 || $cargoFare === 0.0) ? 0 : null));
        $cargoKg = $cargoRaw !== null ? (int) floor((new Mass($cargoRaw, $unit))->toUnit('kg')) : null;
        $payloadKg = null;
        if ($aircraft->zfw && $aircraft->dow) {
            $zfw = $aircraft->zfw->toUnit('kg');
            $dow = $aircraft->dow->toUnit('kg');
            if ($zfw > $dow && $dow > 0) { $payloadKg = (int) floor($zfw - $dow); }
        }
        $passengerWeight = setting('simbrief.noncharter_pax_weight');
        $passengerKg = is_numeric($passengerWeight) && $passengerWeight > 0 ? (new Mass((float) $passengerWeight, 'lbs'))->toUnit('kg') : null;
        return ['seats' => $seats, 'cargo_kg' => $cargoKg, 'payload_kg' => $payloadKg, 'passenger_kg' => $passengerKg];
    }

    public static function issues(string $departure, string $arrival, int $pax, float $cargo, ?Aircraft $aircraft): array
    {
        $issues = [];
        if ($departure === $arrival) { $issues[] = 'Departure and arrival cannot be the same airport.'; }
        $airports = Airport::whereIn('id', [$departure, $arrival])->get()->keyBy('id');
        foreach ([$departure, $arrival] as $id) {
            $airport = $airports->get($id);
            if (!$airport) { $issues[] = 'Airport '.$id.' is missing from the database.'; }
            elseif ($airport->lat === null || $airport->lon === null) { $issues[] = 'Airport '.$id.' has no recorded coordinates.'; }
        }
        if ($pax < 0 || $cargo < 0) { $issues[] = 'Passenger and cargo quantities cannot be negative.'; }
        if (!$aircraft) { $issues[] = 'No valid designated aircraft is recorded.'; return $issues; }
        if ($aircraft->airport_id !== $departure) $issues[] = 'The designated aircraft must be at the departure station.';
        if ($aircraft->status !== AircraftStatus::ACTIVE) { $issues[] = 'The designated aircraft is not active.'; }
        if (!$aircraft->subfleet) { $issues[] = 'The aircraft has no valid subfleet.'; return $issues; }
        $issues = array_merge($issues, app(CharterRunwayService::class)->issues($aircraft, $departure, $arrival));
        $limits = self::limits($aircraft);
        if ($pax > 0 && $limits['seats'] === null) { $issues[] = 'Passenger capacity has not been configured for this subfleet.'; }
        elseif ($limits['seats'] !== null && $pax > $limits['seats']) { $issues[] = 'Requested '.$pax.' passengers exceeds the configured '.$limits['seats'].' seats.'; }
        if ($cargo > 0 && $limits['cargo_kg'] === null) { $issues[] = 'Cargo capacity has not been configured for this subfleet.'; }
        elseif ($limits['cargo_kg'] !== null && $cargo > $limits['cargo_kg']) { $issues[] = 'Requested cargo exceeds the configured '.number_format($limits['cargo_kg']).' kg capacity.'; }
        if ($limits['payload_kg'] !== null && $limits['passenger_kg'] !== null && $pax * $limits['passenger_kg'] + $cargo > $limits['payload_kg']) {
            $issues[] = 'Passengers and cargo exceed the recorded zero-fuel payload limit.';
        }
        return $issues;
    }
}
