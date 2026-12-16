<?php
namespace Modules\OpenSimLoadsheet\Http\Controllers;

use App\Models\Aircraft;
use Illuminate\Http\Request;
use Modules\OpenSimLoadsheet\Services\CargoGeneratorService;
use Modules\OpenSimLoadsheet\Services\WeightBalanceService;

final class ManifestPreviewController
{
    public function generateRandom(Request $request)
    {
        $request->validate([
            'mode' => 'nullable|string|max:32',
            'aircraft_id' => 'nullable|integer|min:1',
            'aircraft_icao' => 'nullable|string|max:12',
            'fuel_kg' => 'nullable|numeric|min:0|max:500000',
        ]);
        try {
            $mode = $request->input('mode', 'freighter');
            $aircraftId = $request->input('aircraft_id');
            $aircraftIcao = $request->input('aircraft_icao');

            $aircraft = null;
            if ($aircraftId) {
                $aircraft = Aircraft::find($aircraftId);
                if ($aircraft) {
                    $aircraftIcao = $aircraft->icao;
                }
            }

            $icao = $aircraftIcao ?: 'A320';
            $specs = WeightBalanceService::getAircraftSpecs($icao);

            if ($mode === 'freighter') {
                $maxPayload = max(4000, ($specs['mzfw'] > $specs['oew']) ? ($specs['mzfw'] - $specs['oew']) : 18000);
                $targetPayload = (int) round($maxPayload * (rand(65, 92) / 100));
                $manifest = CargoGeneratorService::generateFreighterManifest($targetPayload, $icao);

                $fuelKg = (int) $request->input('fuel_kg', 6500);

                $computed = WeightBalanceService::compute([
                    'pax_count'     => 0,
                    'bag_count'     => 0,
                    'cargo_kg'      => $manifest['total_cargo_kg'],
                    'fuel_kg'       => $fuelKg,
                    'pax_weight_kg' => 0,
                    'bag_weight_kg' => 0,
                    'oew_kg'        => $specs['oew'],
                    'mtow_kg'       => $specs['mtow'],
                    'mzfw_kg'       => $specs['mzfw'],
                ]);
            } else {
                $maxPax = $specs['max_pax'] ?: 180;
                $manifest = CargoGeneratorService::generatePassengerManifest($maxPax, 3500);

                $fuelKg = (int) $request->input('fuel_kg', 6500);

                $computed = WeightBalanceService::compute([
                    'pax_count'     => $manifest['pax_count'],
                    'bag_count'     => $manifest['bag_count'],
                    'cargo_kg'      => $manifest['belly_cargo_kg'],
                    'fuel_kg'       => $fuelKg,
                    'pax_weight_kg' => (int) config('cargoload.std_pax_weight_kg', 84),
                    'bag_weight_kg' => (int) config('cargoload.std_bag_weight_kg', 13),
                    'oew_kg'        => $specs['oew'],
                    'mtow_kg'       => $specs['mtow'],
                    'mzfw_kg'       => $specs['mzfw'],
                ]);
            }

            return response()->json([
                'success'  => true,
                'mode'     => $mode,
                'manifest' => $manifest,
                'computed' => $computed,
                'specs'    => $specs,
            ]);
        } catch (\Throwable $e) {
            report($e);
            return response()->json([
                'success' => false,
                'message' => 'Could not generate the requested cargo manifest.',
            ], 500);
        }
    }
}
