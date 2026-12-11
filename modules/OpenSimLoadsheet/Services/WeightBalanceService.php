<?php

namespace Modules\OpenSimLoadsheet\Services;

class WeightBalanceService
{
    /**
     * Compute weight and balance from pilot and aircraft inputs.
     *
     * @param array $data [
     *   'pax_count'     => int,
     *   'bag_count'     => int,
     *   'cargo_kg'      => int,
     *   'fuel_kg'       => int,
     *   'pax_weight_kg' => int (optional),
     *   'bag_weight_kg' => int (optional),
     *   'oew_kg'        => int (optional),
     *   'mtow_kg'       => int (optional),
     *   'mzfw_kg'       => int (optional),
     * ]
     * @return array
     */
    public static function compute(array $data): array
    {
        $stdPaxWt = (int) config('opensimloadsheet.std_pax_weight_kg', 84);
        $stdBagWt = (int) config('opensimloadsheet.std_bag_weight_kg', 13);

        $pax     = max(0, (int) ($data['pax_count'] ?? 0));
        $bags    = max(0, (int) ($data['bag_count'] ?? $pax));
        $cargoKg = max(0, (int) ($data['cargo_kg'] ?? 0));
        $fuelKg  = max(0, (int) ($data['fuel_kg'] ?? 0));
        $paxWt   = max(1, (int) ($data['pax_weight_kg'] ?? $stdPaxWt));
        $bagWt   = max(0, (int) ($data['bag_weight_kg'] ?? $stdBagWt));
        $oewKg   = max(0, (int) ($data['oew_kg'] ?? 0));
        $mtowKg  = max(0, (int) ($data['mtow_kg'] ?? 0));
        $mzfwKg  = max(0, (int) ($data['mzfw_kg'] ?? 0));

        // Subtotals
        $paxTotalKg = $pax * $paxWt;
        $bagTotalKg = $bags * $bagWt;
        $payloadKg  = $paxTotalKg + $bagTotalKg + $cargoKg;

        // Zero Fuel Weight & Takeoff Weight
        $zfwKg = $oewKg + $payloadKg;
        $towKg = $zfwKg + $fuelKg;

        // Conversions to LBS (SimBrief native unit)
        $kgToLbs = 2.20462262;
        $payloadLbs = (int) round($payloadKg * $kgToLbs);
        $zfwLbs     = (int) round($zfwKg * $kgToLbs);
        $towLbs     = (int) round($towKg * $kgToLbs);
        $fuelLbs    = (int) round($fuelKg * $kgToLbs);

        // Percentage Limits check
        $towPct = $mtowKg > 0 ? round(($towKg / $mtowKg) * 100, 1) : 0;
        $zfwPct = $mzfwKg > 0 ? round(($zfwKg / $mzfwKg) * 100, 1) : 0;

        $status = 'safe';
        $warnings = [];

        if ($mtowKg > 0 && $towKg > $mtowKg) {
            $status = 'danger';
            $warnings[] = "Takeoff Weight exceeds MTOW by " . number_format($towKg - $mtowKg) . " kg!";
        } elseif ($mtowKg > 0 && $towPct >= config('opensimloadsheet.tow_warning_pct', 98)) {
            $status = 'warning';
            $warnings[] = "TOW is at {$towPct}% of MTOW (near maximum limit).";
        }

        if ($mzfwKg > 0 && $zfwKg > $mzfwKg) {
            $status = 'danger';
            $warnings[] = "Zero Fuel Weight exceeds MZFW by " . number_format($zfwKg - $mzfwKg) . " kg!";
        } elseif ($mzfwKg > 0 && $zfwPct >= config('opensimloadsheet.zfw_warning_pct', 95)) {
            if ($status !== 'danger') $status = 'warning';
            $warnings[] = "ZFW is at {$zfwPct}% of MZFW.";
        }

        return [
            'pax_count'     => $pax,
            'bag_count'     => $bags,
            'pax_total_kg'  => $paxTotalKg,
            'bag_total_kg'  => $bagTotalKg,
            'cargo_kg'      => $cargoKg,
            'fuel_kg'       => $fuelKg,
            'payload_kg'    => $payloadKg,
            'payload_lbs'   => $payloadLbs,
            'oew_kg'        => $oewKg,
            'zfw_kg'        => $zfwKg,
            'zfw_lbs'       => $zfwLbs,
            'tow_kg'        => $towKg,
            'tow_lbs'       => $towLbs,
            'fuel_lbs'      => $fuelLbs,
            'cg_pct'        => null,
            'tow_pct'       => $towPct,
            'zfw_pct'       => $zfwPct,
            'status'        => $status,
            'warnings'      => $warnings,
            'simbrief'      => [
                'pax'     => $pax,
                'cargo'   => round($cargoKg * $kgToLbs / 1000, 1), // klbs
                'payload' => $payloadLbs,
                'fuel'    => $fuelLbs,
                'zfw'     => $zfwLbs,
                'tow'     => $towLbs,
            ],
        ];
    }

    /**
     * Get or estimate OEW, MTOW, and MZFW specs by ICAO aircraft code.
     */
    public static function getAircraftSpecs(?string $icaoType): array
    {
        $lookup = [
            // Airbus
            'A318' => ['oew' => 39500, 'mzfw' => 54500, 'mtow' => 68000, 'max_pax' => 132],
            'A319' => ['oew' => 40800, 'mzfw' => 58500, 'mtow' => 75500, 'max_pax' => 156],
            'A320' => ['oew' => 42600, 'mzfw' => 62500, 'mtow' => 78000, 'max_pax' => 180],
            'A20N' => ['oew' => 44300, 'mzfw' => 64300, 'mtow' => 79000, 'max_pax' => 186],
            'A321' => ['oew' => 48500, 'mzfw' => 73800, 'mtow' => 93500, 'max_pax' => 220],
            'A21N' => ['oew' => 50100, 'mzfw' => 75600, 'mtow' => 97000, 'max_pax' => 244],
            'A332' => ['oew' => 119600, 'mzfw' => 170000, 'mtow' => 233000, 'max_pax' => 293],
            'A333' => ['oew' => 124500, 'mzfw' => 175000, 'mtow' => 242000, 'max_pax' => 335],
            'A339' => ['oew' => 132000, 'mzfw' => 181000, 'mtow' => 251000, 'max_pax' => 310],
            'A343' => ['oew' => 129300, 'mzfw' => 178000, 'mtow' => 275000, 'max_pax' => 295],
            'A359' => ['oew' => 142000, 'mzfw' => 195700, 'mtow' => 280000, 'max_pax' => 350],
            'A35K' => ['oew' => 155000, 'mzfw' => 220000, 'mtow' => 319000, 'max_pax' => 410],
            'A388' => ['oew' => 277000, 'mzfw' => 369000, 'mtow' => 575000, 'max_pax' => 555],

            // Boeing
            'B737' => ['oew' => 38147, 'mzfw' => 54658, 'mtow' => 70080, 'max_pax' => 149],
            'B738' => ['oew' => 41413, 'mzfw' => 62732, 'mtow' => 79015, 'max_pax' => 189],
            'B38M' => ['oew' => 45070, 'mzfw' => 65952, 'mtow' => 82190, 'max_pax' => 189],
            'B739' => ['oew' => 44677, 'mzfw' => 67721, 'mtow' => 85139, 'max_pax' => 220],
            'B744' => ['oew' => 181120, 'mzfw' => 246074, 'mtow' => 396890, 'max_pax' => 416],
            'B748' => ['oew' => 197131, 'mzfw' => 295289, 'mtow' => 447696, 'max_pax' => 467],
            'B752' => ['oew' => 58000, 'mzfw' => 85275, 'mtow' => 115660, 'max_pax' => 228],
            'B763' => ['oew' => 90010, 'mzfw' => 136077, 'mtow' => 186880, 'max_pax' => 269],
            'B772' => ['oew' => 138100, 'mzfw' => 195045, 'mtow' => 297550, 'max_pax' => 312],
            'B77W' => ['oew' => 167829, 'mzfw' => 237682, 'mtow' => 351534, 'max_pax' => 396],
            'B788' => ['oew' => 119950, 'mzfw' => 161025, 'mtow' => 227930, 'max_pax' => 242],
            'B789' => ['oew' => 128850, 'mzfw' => 181437, 'mtow' => 254011, 'max_pax' => 290],
            'B78X' => ['oew' => 135500, 'mzfw' => 192777, 'mtow' => 254011, 'max_pax' => 330],

            // Regional & Embraer
            'E170' => ['oew' => 21140, 'mzfw' => 30140, 'mtow' => 37200, 'max_pax' => 78],
            'E175' => ['oew' => 21890, 'mzfw' => 31790, 'mtow' => 40370, 'max_pax' => 88],
            'E190' => ['oew' => 28080, 'mzfw' => 40800, 'mtow' => 51800, 'max_pax' => 114],
            'E195' => ['oew' => 28970, 'mzfw' => 42500, 'mtow' => 52290, 'max_pax' => 124],
            'CRJ2' => ['oew' => 13740, 'mzfw' => 19958, 'mtow' => 24040, 'max_pax' => 50],
            'CRJ7' => ['oew' => 20069, 'mzfw' => 28259, 'mtow' => 34019, 'max_pax' => 78],
            'CRJ9' => ['oew' => 21546, 'mzfw' => 31751, 'mtow' => 38329, 'max_pax' => 90],
            'DH8D' => ['oew' => 17185, 'mzfw' => 25855, 'mtow' => 29257, 'max_pax' => 78],
            'AT76' => ['oew' => 13300, 'mzfw' => 21000, 'mtow' => 23000, 'max_pax' => 72],
        ];

        return $lookup[strtoupper(trim((string) $icaoType))] ?? [];
    }
}
