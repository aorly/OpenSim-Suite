<?php

namespace Modules\OpenSimHangar\Services;

use App\Models\Subfleet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AircraftReference
{
    public static function mtowForSubfleet(?Subfleet $subfleet): ?float
    {
        if (!$subfleet) {
            return null;
        }

        if ((float) $subfleet->gross_weight > 0) {
            return (float) $subfleet->gross_weight;
        }

        $icao = strtoupper(trim((string) $subfleet->type));
        if (Schema::hasTable('jetsgo_fleet_subfleet_specs')) {
            $weight = DB::table('jetsgo_fleet_subfleet_specs')->where('icao', $icao)->value('gross_weight');
            if ((float) $weight > 0) {
                return (float) $weight;
            }
        }

        return isset(self::operatingFigures()[$icao][2])
            ? (float) self::operatingFigures()[$icao][2]
            : null;
    }

    /**
     * Published maximum figures in kg. Payload is shared by passengers and cargo.
     * Airbus: https://www.aircraft.airbus.com/en/aircraft
     * ATR: https://www.atr-aircraft.com/regional-mobility/regional-aircraft/
     * Embraer: https://www.embraercommercialaviation.com/our-aircraft/
     * Boeing: https://www.boeing.com/commercial/airports/plan-manuals
     * CRJ: https://mhirj.com/en/products-and-services/crj-series
     * Dash 8: https://dehavilland.com/dash-8-400/
     * Cessna: https://cessna.txtav.com/
     * Airbus fuel volumes are converted using a planning density of 0.8 kg/L.
     * CRJ fuel volumes are converted using 0.803 kg/L.
     */
    public static function operatingFigures(): array
    {
        return [
            // Airbus aircraft characteristics; fuel volume converted at 0.8 kg/L.
            'A319' => [null, 24152, 75500],
            'A320' => [null, 21760, 78000],
            'A20N' => [null, 21384, 79000],
            'A321' => [null, 24024, 93500],
            'A21N' => [null, 26352, 97000],
            'A332' => [null, 111272, 251000],
            'A333' => [null, 111272, 242000],
            'A338' => [null, 111272, 251000],
            'A339' => [null, 111272, 253000],
            'A359' => [null, 133190, 283000],
            'A35K' => [null, 134640, 324000],
            'A388' => [null, 256000, 575000],
            // ATR and Embraer publish all three maximum mass figures directly.
            'AT46' => [5250, 4500, 18600],
            'AT76' => [7400, 5000, 23000],
            'E170' => [9743, 9335, 38600],
            'E175' => [10094, 9335, 40370],
            'E190' => [13047, 12971, 51800],
            'E195' => [13917, 12971, 52290],
            'E290' => [13500, 13690, 56400],
            'E295' => [16150, 13690, 61500],
            // Boeing airport-planning manuals and current family specifications.
            'B737' => [17554, 20894, 70080],
            'B738' => [21319, 20894, 79010],
            'B739' => [null, null, 85130],
            'B38M' => [20882, 20731, 82640],
            'B39M' => [null, null, 88310],
            'B748' => [76067, 191603, 447695],
            'B772' => [null, null, 297550],
            'B77W' => [null, null, 351530],
            'B788' => [null, null, 227930],
            'B789' => [null, null, 259220],
            'B78X' => [null, 101522, 260360],
            // MHIRJ CRJ data and Transport Canada CRJ fuel capacities.
            'CRJ7' => [8190, 8815, 34019],
            'CRJ9' => [10247, 8815, 38330],
            'CRJX' => [11966, 8939, 41640],
            'DH8D' => [9766, 5318, 30481],
            // Textron's current representative specifications.
            'C172' => [395, 144, 1157],
            'C182' => [431, 237, 1406],
            'C208' => [1393, 1009, 3629],
            'C25B' => [968, 2136, 6291],
            'C25C' => [998, 2644, 7761],
        ];
    }

    public static function all(): array
    {
        // Editable reference layouts. Actual airline seating can differ.
        // Fuel types: 0 Avgas, 1 Jet A.
        return [
            'A319' => ['Airbus', 'A319-100', 1, 124],
            'A320' => ['Airbus', 'A320-200', 1, 150],
            'A20N' => ['Airbus', 'A320neo', 1, 180],
            'A321' => ['Airbus', 'A321-200', 1, 185],
            'A21N' => ['Airbus', 'A321neo', 1, 206],
            'A332' => ['Airbus', 'A330-200', 1, 247],
            'A333' => ['Airbus', 'A330-300', 1, 277],
            'A338' => ['Airbus', 'A330-800', 1, 257],
            'A339' => ['Airbus', 'A330-900', 1, 287],
            'A359' => ['Airbus', 'A350-900', 1, 300],
            'A35K' => ['Airbus', 'A350-1000', 1, 350],
            'A388' => ['Airbus', 'A380-800', 1, 525],
            'B712' => ['Boeing', '717-200', 1, 106],
            'B737' => ['Boeing', '737-700', 1, 126],
            'B738' => ['Boeing', '737-800', 1, 162],
            'B739' => ['Boeing', '737-900', 1, 177],
            'B38M' => ['Boeing', '737 MAX 8', 1, 178],
            'B39M' => ['Boeing', '737 MAX 9', 1, 193],
            'B744' => ['Boeing', '747-400', 1, 416],
            'B748' => ['Boeing', '747-8', 1, 467],
            'B752' => ['Boeing', '757-200', 1, 200],
            'B763' => ['Boeing', '767-300', 1, 269],
            'B772' => ['Boeing', '777-200', 1, 314],
            'B77W' => ['Boeing', '777-300ER', 1, 365],
            'B788' => ['Boeing', '787-8', 1, 242],
            'B789' => ['Boeing', '787-9', 1, 290],
            'B78X' => ['Boeing', '787-10', 1, 330],
            'E170' => ['Embraer', 'E170', 1, 72],
            'E175' => ['Embraer', 'E175', 1, 78],
            'E190' => ['Embraer', 'E190', 1, 100],
            'E195' => ['Embraer', 'E195', 1, 116],
            'E290' => ['Embraer', 'E190-E2', 1, 114],
            'E295' => ['Embraer', 'E195-E2', 1, 132],
            'AT72' => ['ATR', 'ATR 72', 1, 72],
            'AT76' => ['ATR', 'ATR 72-600', 1, 72],
            'AT43' => ['ATR', 'ATR 42-300', 1, 48],
            'AT45' => ['ATR', 'ATR 42-500', 1, 48],
            'AT46' => ['ATR', 'ATR 42-600', 1, 48],
            'DH8D' => ['De Havilland Canada', 'Dash 8-400', 1, 78],
            'CRJ7' => ['Bombardier', 'CRJ700', 1, 70],
            'CRJ9' => ['Bombardier', 'CRJ900', 1, 90],
            'CRJX' => ['Bombardier', 'CRJ1000', 1, 100],
            'C25A' => ['Cessna', 'Citation CJ2', 1, 7],
            'C25B' => ['Cessna', 'Citation CJ3', 1, 8],
            'C25C' => ['Cessna', 'Citation CJ4', 1, 10],
            'C172' => ['Cessna', '172 Skyhawk', 0, 4],
            'C182' => ['Cessna', '182 Skylane', 0, 4],
            'C208' => ['Cessna', '208 Caravan', 1, 9],
            'BE20' => ['Beechcraft', 'King Air 200', 1, 9],
            'PC12' => ['Pilatus', 'PC-12', 1, 9],
        ];
    }
}
