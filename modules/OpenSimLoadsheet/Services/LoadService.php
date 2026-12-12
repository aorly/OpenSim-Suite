<?php
namespace Modules\OpenSimLoadsheet\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Arr;
use Modules\OpenSimCore\Services\PilotBookings;
use Modules\OpenSimLoadsheet\Models\CargoManifest;

final class LoadService
{
    public function history(int $pilot)
    {
        return CargoManifest::where('user_id',$pilot)->orderByDesc('id')->limit(20)->get();
    }

    public function plan(int $pilot, int $id, array $input, bool $save): array
    {
        return DB::transaction(function () use ($pilot,$id,$input,$save) {
            $bid = app(PilotBookings::class)->lock($pilot,$id);
            $spec = WeightBalanceService::getAircraftSpecs($bid->aircraft?->icao);
            $fields = Arr::only($input,['pax_count','bag_count','cargo_kg','fuel_kg','pax_weight_kg','bag_weight_kg']);
            $calc = WeightBalanceService::compute($fields + [
                'oew_kg'=>$spec['oew'] ?? 0, 'mtow_kg'=>$spec['mtow'] ?? 0, 'mzfw_kg'=>$spec['mzfw'] ?? 0,
            ]);
            $manifest = new CargoManifest($fields + [
                'user_id'=>$pilot,'flight_id'=>$bid->flight_id,'aircraft_id'=>$bid->aircraft_id,
                'payload_kg'=>$calc['payload_kg'],'zfw_kg'=>$spec ? $calc['zfw_kg'] : null,
                'tow_kg'=>$spec ? $calc['tow_kg'] : null,
            ]);
            $warnings = $calc['warnings'];
            if (!$spec) $warnings[] = 'No reference weights for this booking. Only payload is available.';
            if ($spec && $calc['pax_count'] > $spec['max_pax']) $warnings[] = 'Passenger count exceeds the reference capacity.';
            $seats = $bid->aircraft_id
                ? app(\Modules\OpenSimCore\Services\CapabilityRegistry::class)->resolve('fleet.registry')?->seats($bid->aircraft_id)
                : null;
            if ($seats !== null && $calc['pax_count'] > $seats) {
                $warnings[] = 'Passenger count exceeds the configured cabin of '.$seats.' seats.';
            }
            if ($save) {
                if ($calc['cargo_kg'] > 0) {
                    $cargo = $calc['pax_count'] > 0
                        ? CargoGeneratorService::generatePassengerManifest($calc['pax_count'], $calc['cargo_kg'], $calc['cargo_kg'])
                        : CargoGeneratorService::generateFreighterManifest($calc['cargo_kg'], $bid->aircraft?->icao);
                    $manifest->notes = collect($cargo['items'])->map(fn($item) =>
                        $item['awb'].' · '.$item['commodity'].' · '.$item['weight_kg'].' kg'
                    )->implode("\n");
                }
                $manifest->save();
            }
            return ['manifest'=>$manifest,'warnings'=>$warnings];
        });
    }
}
