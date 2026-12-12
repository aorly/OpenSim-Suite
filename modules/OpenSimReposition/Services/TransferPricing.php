<?php

namespace Modules\OpenSimReposition\Services;

use App\Models\Aircraft;
use App\Models\Enums\FuelType;
use App\Models\Enums\PirepState;
use App\Models\Pirep;
use App\Services\AirportService;
use App\Support\Money;
use Illuminate\Validation\ValidationException;

class TransferPricing
{
    public function quote(Aircraft $aircraft, string $destination, array $policy): array
    {
        $from = $aircraft->airport;
        $to = \App\Models\Airport::findOrFail($destination);
        $distance = app(\Modules\OpenSimCore\Services\StationDistance::class)->distance([$from->lat,$from->lon],[$to->lat,$to->lon]);
        if (!$distance || !is_finite((float) $distance) || $distance <= 0) {
            $this->fail('The recorded airport coordinates do not provide a valid transfer distance.');
        }
        $data = [
            'mode' => $policy['pricing_mode'], 'distance_nm' => round($distance, 2),
            'currency' => setting('units.currency', 'USD'), 'precision' => (new Money(0))->getPrecision(),
            'registration' => $aircraft->registration, 'components' => [],
        ];
        if ($policy['pricing_mode'] === 'free') {
            $data['basis'] = 'Airline policy: free aircraft positioning';
            $data['amount_minor'] = 0;
            return $data;
        }
        if ($policy['pricing_mode'] === 'fixed') {
            $data['basis'] = 'Configured fixed transfer tariff';
            $data['amount_minor'] = (int) $policy['fixed_amount_minor'];
            $data['components'][] = ['label' => 'Transfer tariff', 'amount_minor' => $data['amount_minor']];
            return $data;
        }

        $stats = Pirep::where('state', PirepState::ACCEPTED)
            ->whereHas('aircraft', fn ($query) => $query->where('subfleet_id', $aircraft->subfleet_id))
            ->where('fuel_used', '>', 0)->where('distance', '>', 0)
            ->selectRaw('COUNT(*) AS samples, SUM(fuel_used) AS total_fuel, SUM(distance) AS total_distance')->first();
        if (!$stats || $stats->samples < 1 || $stats->total_distance <= 0) {
            if (!empty($policy['fixed_amount_minor']) && (int) $policy['fixed_amount_minor'] > 0) {
                $data['basis'] = 'Configured fixed transfer tariff';
                $data['amount_minor'] = (int) $policy['fixed_amount_minor'];
                $data['components'][] = ['label' => 'Transfer tariff', 'amount_minor' => $data['amount_minor']];
                return $data;
            }
            $this->fail('No accepted fuel-and-distance records exist for this subfleet. An administrator can configure a fixed tariff in Aircraft Transfers.');
        }
        $origin = $aircraft->airport;
        $fuelKey = match ((int) $aircraft->subfleet->fuel_type) {
            FuelType::LOW_LEAD => ['fuel_100ll_cost', 'airports.default_100ll_fuel_cost'],
            FuelType::MOGAS => ['fuel_mogas_cost', 'airports.default_mogas_fuel_cost'],
            default => ['fuel_jeta_cost', 'airports.default_jet_a_fuel_cost'],
        };
        $unitPrice = (float) ($origin->{$fuelKey[0]} ?: setting($fuelKey[1], 0));
        if (!is_finite($unitPrice) || $unitPrice <= 0) $this->fail('The departure airport needs a configured fuel price before an automatic quote can be issued.');
        $fuelQuantity = (float) $stats->total_fuel / (float) $stats->total_distance * (new \App\Support\Units\Distance($distance,'nmi'))->internal();
        $fuelCost = $this->minor($fuelQuantity * $unitPrice);
        $arrival = \App\Models\Airport::findOrFail($destination);
        $handling = max(0, (float) ($origin->ground_handling_cost ?? setting('airports.default_ground_handling_cost', 0)))
            + max(0, (float) ($arrival->ground_handling_cost ?? setting('airports.default_ground_handling_cost', 0)));
        $multiplier = $aircraft->subfleet->ground_handling_multiplier;
        $handlingCost = $this->minor($handling * ($multiplier === null ? 1 : max(0, (float) $multiplier) / 100));
        $data['basis'] = 'Recorded subfleet fuel use, airport fuel price and ground handling';
        $data['samples'] = (int) $stats->samples;
        $data['fuel_quantity_internal'] = round($fuelQuantity, 3);
        $data['fuel_unit'] = config('phpvms.internal_units.fuel');
        $data['fuel_price_per_unit'] = $unitPrice;
        $data['components'] = [
            ['label' => 'Estimated positioning fuel', 'amount_minor' => $fuelCost],
            ['label' => 'Departure and arrival handling', 'amount_minor' => $handlingCost],
            ['label' => 'Configured service fee', 'amount_minor' => (int) $policy['service_fee_minor']],
        ];
        $data['amount_minor'] = array_sum(array_column($data['components'], 'amount_minor'));
        if ($data['amount_minor'] <= 0) $this->fail('The calculated transfer price is invalid. Please request an administrator review.');
        return $data;
    }

    private function minor(float $amount): int
    {
        if (!is_finite($amount) || $amount < 0 || $amount > 100000000) $this->fail('The configured transfer cost is outside the supported range.');
        return (int) round($amount * (10 ** (new Money(0))->getPrecision()));
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['aircraft_id' => $message]);
    }
}
