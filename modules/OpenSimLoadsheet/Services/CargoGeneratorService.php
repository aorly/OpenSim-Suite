<?php

namespace Modules\OpenSimLoadsheet\Services;

class CargoGeneratorService
{
    /**
     * Database of realistic air cargo commodities with IMP special handling codes.
     */
    public const PROFILES = [
        'mixed'=>'General freight', 'express'=>'Express & mail', 'fresh'=>'Perishables',
        'medical'=>'Medical supplies', 'tech'=>'Technology', 'industrial'=>'Industrial freight',
    ];

    public static function shipments(int $kg, string $profile, callable $draw): array
    {
        $pool = match ($profile) {
            'express'=>[17,18], 'fresh'=>[9,10,11], 'medical'=>[0,1,2],
            'tech'=>[3,4], 'industrial'=>[7,8,12,13,14],
            default=>[0,3,4,6,9,10,11,17,18],
        };
        $count = min(count($pool), (int) ceil($kg / 350), $draw(2, 5));
        $items = [];
        while ($count > 0) {
            $index = array_splice($pool, $draw(0, count($pool)-1), 1)[0];
            $weight = $count === 1 ? $kg : $draw(1, (int) floor($kg / $count * 1.5));
            $items[] = self::$cargoItems[$index] + ['kg'=>$weight];
            $kg -= $weight;
            $count--;
        }
        return $items;
    }

    protected static array $cargoItems = [
        // Pharmaceuticals & Cold Chain
        [
            'commodity'   => 'Pharmaceutical Vaccines & Cold Chain Biologics',
            'package'     => 'Envirotainer RKN e1 Active Temp Pods',
            'handling'    => 'COL / PER',
            'handling_desc' => 'Temperature Controlled +2°C to +8°C',
            'density'     => 'medium',
            'priority'    => 'URGENT',
        ],
        [
            'commodity'   => 'Active Pharmaceutical Ingredients (API)',
            'package'     => 'Fiber Drums on Heat-Treated Skids',
            'handling'    => 'PIL / GEN',
            'handling_desc' => 'Keep Dry & Ambient Controlled',
            'density'     => 'high',
            'priority'    => 'HIGH',
        ],
        [
            'commodity'   => 'Medical Blood Plasma & Diagnostic Serums',
            'package'     => 'Insulated Dry Ice Cryo-Boxes',
            'handling'    => 'ICE / PER',
            'handling_desc' => 'Dry Ice (UN1845) - Carbon Dioxide Solid',
            'density'     => 'medium',
            'priority'    => 'URGENT',
        ],

        // High-Tech & Electronics
        [
            'commodity'   => 'Semiconductor Microchips & Silicon Wafer Trays',
            'package'     => 'Anti-Static Nitrogen-Sealed Cases',
            'handling'    => 'VAL / EBI',
            'handling_desc' => 'Moisture Barrier & Shock Sensitive',
            'density'     => 'medium',
            'priority'    => 'HIGH',
        ],
        [
            'commodity'   => 'AI Data Center Accelerators & Server Blades',
            'package'     => 'Reinforced Flight Cases',
            'handling'    => 'GEN / HEA',
            'handling_desc' => 'Heavy Sensitive Electronics - No Top Load',
            'density'     => 'high',
            'priority'    => 'NORMAL',
        ],
        [
            'commodity'   => 'Lithium-Ion Battery Modules (UN3480 / PI965)',
            'package'     => 'UN-Certified Fire-Retardant Boxes',
            'handling'    => 'ELI / CAO',
            'handling_desc' => 'Class 9 Dangerous Goods - Cargo Aircraft Only',
            'density'     => 'high',
            'priority'    => 'HIGH',
        ],
        [
            'commodity'   => 'High-Fashion Designer Garments & Haute Couture',
            'package'     => 'Garment-on-Hanger (GOH) Wardrobes',
            'handling'    => 'GOH / VAL',
            'handling_desc' => 'Clean Stowage - No Odour Contamination',
            'density'     => 'low',
            'priority'    => 'NORMAL',
        ],

        // Aviation & Aerospace
        [
            'commodity'   => 'CFM LEAP-1A Turbofan Engine Fan Cowling & Blisk',
            'package'     => 'Aerospace Certified Cradle & Straps',
            'handling'    => 'AOG / HEA',
            'handling_desc' => 'Aircraft on Ground - Top Dispatch Priority',
            'density'     => 'high',
            'priority'    => 'EXPEDITE',
        ],
        [
            'commodity'   => 'Carbon-Composite Aircraft Winglet Spares',
            'package'     => 'Custom Molded Aerospace Wooden Skid',
            'handling'    => 'AOG / BIG',
            'handling_desc' => 'Over-length Cargo - Secure Lashing Mandatory',
            'density'     => 'medium',
            'priority'    => 'EXPEDITE',
        ],

        // Perishables & Foodstuff
        [
            'commodity'   => 'Fresh Atlantic Bluefin Tuna & Swordfish Loins',
            'package'     => 'Poly-Lined Wet Ice Waxed Cartons',
            'handling'    => 'WET / PER',
            'handling_desc' => 'Perishable Wet Cargo - Plastic Floor Liner Required',
            'density'     => 'high',
            'priority'    => 'URGENT',
        ],
        [
            'commodity'   => 'Dutch Cut Flowers & Tropical Orchids',
            'package'     => 'Perforated Aerated Air-Freight Boxes',
            'handling'    => 'PEF / PER',
            'handling_desc' => 'Maintain +5°C Ventilation Vent Clear',
            'density'     => 'low',
            'priority'    => 'HIGH',
        ],
        [
            'commodity'   => 'Alentejo & Douro Vintage Fine Wines',
            'package'     => 'Reinforced Wooden Export Crates',
            'handling'    => 'FRAG / GEN',
            'handling_desc' => 'Glass Bottles - Temperature Protected Compartment',
            'density'     => 'high',
            'priority'    => 'NORMAL',
        ],

        // Industrial & Automotive
        [
            'commodity'   => 'Formula Racing Vehicle Carbon Monocoque & Spares',
            'package'     => 'Padded Carbon Transportation Racks',
            'handling'    => 'VAL / BIG',
            'handling_desc' => 'High Value Motorsport Equipment',
            'density'     => 'medium',
            'priority'    => 'URGENT',
        ],
        [
            'commodity'   => 'Industrial Deep-Sea Drill Valves & Actuators',
            'package'     => 'Heavy Steel Base Plate Skids',
            'handling'    => 'HEA',
            'handling_desc' => 'Heavy Piece (>150kg/piece) - Shoring Applied',
            'density'     => 'high',
            'priority'    => 'NORMAL',
        ],
        [
            'commodity'   => 'Automotive Robotic Welding Arms & Servos',
            'package'     => 'Sealed Plywood Shipping Crates',
            'handling'    => 'HEA / GEN',
            'handling_desc' => 'Industrial Assembly Line Spare Parts',
            'density'     => 'high',
            'priority'    => 'NORMAL',
        ],

        // Special & Humanitarian
        [
            'commodity'   => 'Emergency Water Purification Units & Field Hospitals',
            'package'     => 'Humanitarian Air-Drop Palletized Units',
            'handling'    => 'HUM',
            'handling_desc' => 'UNICEF Disaster Relief - Expedited Handover',
            'density'     => 'medium',
            'priority'    => 'EXPEDITE',
        ],
        [
            'commodity'   => 'Live Tropical Marine Reef Specimens',
            'package'     => 'Oxygenated Sealed Water Pods',
            'handling'    => 'AVI',
            'handling_desc' => 'Live Animals - In-Cabin Pressure & Temp Check Required',
            'density'     => 'medium',
            'priority'    => 'URGENT',
        ],
        [
            'commodity'   => 'Consolidated E-Commerce Express Mail Pouches',
            'package'     => 'Reinforced Courier Sacks & Mail Totes',
            'handling'    => 'MAL / XPS',
            'handling_desc' => 'Priority Express Airmail Post',
            'density'     => 'low',
            'priority'    => 'HIGH',
        ],
        [
            'commodity'   => 'Diplomatic Courier Sealed Consular Pouches',
            'package'     => 'Tamper-Evident Titanium Vault Pods',
            'handling'    => 'DIP / VAL',
            'handling_desc' => 'Diplomatic Immunity - Do Not Open or X-Ray',
            'density'     => 'medium',
            'priority'    => 'EXPEDITE',
        ],
    ];

    /**
     * Generate an air waybill number (AWB) in standard IATA 3-4-4 format.
     */
    public static function generateAwb(): string
    {
        $prefix = '000';
        $serial1 = str_pad((string) rand(1000, 9999), 4, '0', STR_PAD_LEFT);
        $serial2 = str_pad((string) rand(1000, 9999), 4, '0', STR_PAD_LEFT);
        return "{$prefix}-{$serial1} {$serial2}";
    }

    /**
     * Generate a Unit Load Device (ULD) container/pallet identifier.
     */
    public static function generateUld(string $type = 'PAG'): string
    {
        $serial = str_pad((string) rand(10000, 99999), 5, '0', STR_PAD_LEFT);
        return "{$type} {$serial} SIM";
    }

    /**
     * Generate a full simulated freighter cargo manifest.
     *
     * @param int $targetPayloadKg Desired total cargo weight or max aircraft payload capacity
     * @param string|null $icaoType Aircraft ICAO (e.g. 'A321', 'B777', 'A330')
     * @return array
     */
    public static function generateFreighterManifest(int $targetPayloadKg = 18000, ?string $icaoType = 'A321'): array
    {
        // Compartments based on freighter deck structure
        $positions = [
            'MD-01 (Main Deck Fwd)',
            'MD-02 (Main Deck Fwd)',
            'MD-03 (Main Deck Center)',
            'MD-04 (Main Deck Center)',
            'MD-05 (Main Deck Aft)',
            'MD-06 (Main Deck Aft)',
            'LD-FWD (Lower Cargo Fwd)',
            'LD-AFT (Lower Cargo Aft)',
            'BULK (Aft Bulk Compartment)',
        ];

        $uldTypes = ['PAG', 'PMC', 'AKE', 'ALF', 'PLA'];

        // Pick 4 to 7 random items from the database
        $itemCount = min(max(1, $targetPayloadKg), rand(5, min(8, count(self::$cargoItems))));
        $selectedKeys = (array) array_rand(self::$cargoItems, $itemCount);
        shuffle($selectedKeys);

        // Distribute payload weight realistically
        $target = max(1, $targetPayloadKg);
        $weights = [];
        $weightSum = 0;

        foreach ($selectedKeys as $idx) {
            $w = rand(12, 35);
            $weights[] = $w;
            $weightSum += $w;
        }

        $items = [];
        $totalCargoKg = 0;
        $posIndex = 0;

        foreach ($selectedKeys as $i => $itemKey) {
            $base = self::$cargoItems[$itemKey];
            $ratio = $weights[$i] / $weightSum;
            // Reserve one kg per remaining item and conserve the exact total.
            $remaining = $target - $totalCargoKg;
            $left = $itemCount - $i - 1;
            $itemWeightKg = $left ? max(1, min($remaining - $left, (int) round($target * $ratio))) : $remaining;
            $totalCargoKg += $itemWeightKg;

            $pieces = rand(2, 28);
            $uldType = $uldTypes[array_rand($uldTypes)];
            $position = $positions[$posIndex % count($positions)];
            $posIndex++;

            $items[] = [
                'awb'            => self::generateAwb(),
                'commodity'      => $base['commodity'],
                'package'        => "{$pieces} pcs / " . $base['package'],
                'pieces'         => $pieces,
                'weight_kg'      => $itemWeightKg,
                'weight_lbs'     => (int) round($itemWeightKg * 2.20462),
                'uld_id'         => self::generateUld($uldType),
                'position'       => $position,
                'handling'       => $base['handling'],
                'handling_desc'  => $base['handling_desc'],
                'priority'       => $base['priority'],
            ];
        }

        // Compartment weight subtotals for load sheet
        $fwdWeight = 0;
        $aftWeight = 0;
        $midWeight = 0;

        foreach ($items as $itm) {
            if (str_contains($itm['position'], 'Fwd') || str_contains($itm['position'], 'FWD')) {
                $fwdWeight += $itm['weight_kg'];
            } elseif (str_contains($itm['position'], 'Aft') || str_contains($itm['position'], 'AFT') || str_contains($itm['position'], 'BULK')) {
                $aftWeight += $itm['weight_kg'];
            } else {
                $midWeight += $itm['weight_kg'];
            }
        }

        return [
            'mode'             => 'freighter',
            'manifest_number'  => 'NOTOC-' . strtoupper(dechex(time())) . '-' . rand(10, 99),
            'generated_at'     => now()->toIso8601String(),
            'total_cargo_kg'   => $totalCargoKg,
            'total_cargo_lbs'  => (int) round($totalCargoKg * 2.20462),
            'total_pieces'     => array_sum(array_column($items, 'pieces')),
            'total_ulds'       => count($items),
            'items'            => $items,
            'distribution'     => [
                'fwd_kg' => $fwdWeight,
                'mid_kg' => $midWeight,
                'aft_kg' => $aftWeight,
            ],
            'special_handling_summary' => array_values(array_unique(array_column($items, 'handling'))),
        ];
    }

    /**
     * Generate passenger load + belly hold cargo manifest.
     */
    public static function generatePassengerManifest(int $maxPaxCapacity = 180, int $bellyCapacityKg = 3500, ?int $targetCargoKg = null): array
    {
        // Realistic airline load factor: 76% to 96%
        $loadFactor = rand(76, 96) / 100;
        $paxCount = max(1, (int) round($maxPaxCapacity * $loadFactor));
        // Baggage ratio: ~0.85 bags per passenger
        $bagCount = (int) round($paxCount * (rand(75, 95) / 100));

        // Random belly cargo consignments (1 to 2 commercial freight packages)
        $targetCargoKg = $targetCargoKg === null ? null : max(0, $targetCargoKg);
        $cargoItemCount = $targetCargoKg === 0 ? 0 : ($targetCargoKg === 1 ? 1 : rand(1, 2));
        $selectedKeys = $cargoItemCount ? (array) array_rand(self::$cargoItems, $cargoItemCount) : [];
        $bellyItems = [];
        $bellyCargoKg = 0;

        foreach ($selectedKeys as $key) {
            $base = self::$cargoItems[$key];
            $remaining = $targetCargoKg === null ? null : $targetCargoKg - $bellyCargoKg;
            $w = $remaining === null ? rand(min(450, max(1, (int) ($bellyCapacityKg / max(1, $cargoItemCount)))), max(1, min(1800, (int) ($bellyCapacityKg / max(1, $cargoItemCount)))))
                : (count($bellyItems) === $cargoItemCount - 1 ? $remaining : rand(1, $remaining - 1));
            $bellyCargoKg += $w;
            $bellyItems[] = [
                'awb'           => self::generateAwb(),
                'commodity'     => $base['commodity'],
                'package'       => rand(4, 15) . ' Cartons',
                'weight_kg'     => $w,
                'weight_lbs'    => (int) round($w * 2.20462),
                'uld_id'        => self::generateUld('AKE'),
                'position'      => 'Lower Hold Belly ULD',
                'handling'      => $base['handling'],
                'handling_desc' => $base['handling_desc'],
                'priority'      => $base['priority'],
            ];
        }

        $stdPaxWt = (int) config('opensimloadsheet.std_pax_weight_kg', 84);
        $stdBagWt = (int) config('opensimloadsheet.std_bag_weight_kg', 13);
        $totalPayloadKg = ($paxCount * $stdPaxWt) + ($bagCount * $stdBagWt) + $bellyCargoKg;

        return [
            'mode'             => 'passenger',
            'manifest_number'  => 'LDM-' . strtoupper(dechex(time())) . '-' . rand(10, 99),
            'generated_at'     => now()->toIso8601String(),
            'pax_count'        => $paxCount,
            'pax_capacity'     => $maxPaxCapacity,
            'load_factor_pct'  => round($loadFactor * 100),
            'bag_count'        => $bagCount,
            'pax_weight_total' => $paxCount * $stdPaxWt,
            'bag_weight_total' => $bagCount * $stdBagWt,
            'belly_cargo_kg'   => $bellyCargoKg,
            'total_payload_kg' => $totalPayloadKg,
            'total_payload_lbs'=> (int) round($totalPayloadKg * 2.20462),
            'items'            => $bellyItems,
        ];
    }
}
