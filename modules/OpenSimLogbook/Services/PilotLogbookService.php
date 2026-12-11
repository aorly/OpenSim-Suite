<?php

namespace Modules\OpenSimLogbook\Services;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Enums\PirepState;
use App\Models\Pirep;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PilotLogbookService
{
    /**
     * Safely convert any scalar or Unit object (Fuel, Distance, Velocity, etc.) to a float
     */
    public static function toNumeric($value): float
    {
        if (is_null($value)) {
            return 0.0;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        if (is_object($value)) {
            if (method_exists($value, 'local')) {
                try {
                    $val = $value->local();
                    if (is_numeric($val)) {
                        return (float) $val;
                    }
                } catch (\Throwable $e) {}
            }
            if (method_exists($value, 'toUnit')) {
                try {
                    $unit = $value->localUnit ?? ($value->internalUnit ?? 'lbs');
                    $val = $value->toUnit($unit);
                    if (is_numeric($val)) {
                        return (float) $val;
                    }
                } catch (\Throwable $e) {}
            }
            $str = (string) $value;
            return is_numeric($str) ? (float) $str : 0.0;
        }

        return 0.0;
    }

    /**
     * Compute comprehensive career metrics for a pilot
     */
    public static function getCareerStats(User $user): array
    {
        $acceptedPireps = Pirep::where('user_id', $user->id)
            ->where('state', PirepState::ACCEPTED);

        $totalFlights = (clone $acceptedPireps)->count();
        $totalMinutes = (int) round(self::toNumeric((clone $acceptedPireps)->sum('flight_time')));
        $totalHours = round($totalMinutes / 60, 1);
        $hoursFormatted = floor($totalMinutes / 60) . 'h ' . ($totalMinutes % 60) . 'm';

        $totalDistance = (int) round(self::toNumeric((clone $acceptedPireps)->sum('distance')));
        $totalFuel = (int) round(self::toNumeric((clone $acceptedPireps)->sum('fuel_used')));

        $avgMinutes = $totalFlights > 0 ? round($totalMinutes / $totalFlights) : 0;
        $avgTimeFormatted = floor($avgMinutes / 60) . 'h ' . ($avgMinutes % 60) . 'm';

        // Landing rates
        $landingPireps = Pirep::where('user_id', $user->id)
            ->where('state', PirepState::ACCEPTED)
            ->whereNotNull('landing_rate')
            ->where('landing_rate', '!=', 0);

        $avgLandingRate = 0;
        $landingCount = (clone $landingPireps)->count();
        if ($landingCount > 0) {
            $avgLandingRate = round(self::toNumeric((clone $landingPireps)->avg('landing_rate')), 1);
        }

        // Best (smoothest) landing: closest to 0 (highest negative, e.g. -60 is smoother than -400)
        $bestLandingPirep = Pirep::where('user_id', $user->id)
            ->where('state', PirepState::ACCEPTED)
            ->whereNotNull('landing_rate')
            ->where('landing_rate', '<', 0)
            ->orderBy('landing_rate', 'desc')
            ->with(['aircraft', 'dpt_airport', 'arr_airport'])
            ->first();

        // Worst (hardest) landing: deepest negative (e.g. -550 is harder than -150)
        $worstLandingPirep = Pirep::where('user_id', $user->id)
            ->where('state', PirepState::ACCEPTED)
            ->whereNotNull('landing_rate')
            ->where('landing_rate', '<', 0)
            ->orderBy('landing_rate', 'asc')
            ->with(['aircraft', 'dpt_airport', 'arr_airport'])
            ->first();

        return [
            'total_flights'       => $totalFlights,
            'total_minutes'       => $totalMinutes,
            'total_hours'         => $totalHours,
            'hours_formatted'     => $hoursFormatted,
            'total_distance_nm'   => $totalDistance,
            'total_fuel'          => $totalFuel,
            'avg_flight_time'     => $avgTimeFormatted,
            'avg_landing_rate'    => $avgLandingRate,
            'best_landing'        => $bestLandingPirep ? [
                'rate'          => round(self::toNumeric($bestLandingPirep->landing_rate)),
                'pirep_id'      => $bestLandingPirep->id,
                'flight_number' => $bestLandingPirep->ident ?? $bestLandingPirep->flight_number,
                'dpt'           => $bestLandingPirep->dpt_airport_id,
                'arr'           => $bestLandingPirep->arr_airport_id,
                'aircraft'      => $bestLandingPirep->aircraft->registration ?? ($bestLandingPirep->aircraft->icao ?? 'A/C'),
                'date'          => $bestLandingPirep->submitted_at ? $bestLandingPirep->submitted_at->format('d M Y') : $bestLandingPirep->created_at->format('d M Y'),
            ] : null,
            'worst_landing'       => $worstLandingPirep ? [
                'rate'          => round(self::toNumeric($worstLandingPirep->landing_rate)),
                'pirep_id'      => $worstLandingPirep->id,
                'flight_number' => $worstLandingPirep->ident ?? $worstLandingPirep->flight_number,
                'dpt'           => $worstLandingPirep->dpt_airport_id,
                'arr'           => $worstLandingPirep->arr_airport_id,
                'aircraft'      => $worstLandingPirep->aircraft->registration ?? ($worstLandingPirep->aircraft->icao ?? 'A/C'),
                'date'          => $worstLandingPirep->submitted_at ? $worstLandingPirep->submitted_at->format('d M Y') : $worstLandingPirep->created_at->format('d M Y'),
            ] : null,
        ];
    }

    /**
     * Group flight hours and flights by aircraft type / subfleet
     */
    public static function getAircraftStats(User $user): array
    {
        $pireps = Pirep::where('user_id', $user->id)
            ->where('state', PirepState::ACCEPTED)
            ->with(['aircraft.subfleet'])
            ->get();

        $byType = [];
        $totalMinutes = 0;

        foreach ($pireps as $p) {
            $aircraft = $p->aircraft;
            $typeCode = 'OTHER';

            if ($aircraft) {
                $typeCode = $aircraft->icao ?: ($aircraft->subfleet->type ?? ($aircraft->name ?? 'A/C'));
            }

            if (!isset($byType[$typeCode])) {
                $byType[$typeCode] = [
                    'code'          => $typeCode,
                    'name'          => $aircraft ? ($aircraft->name ?? $typeCode) : 'Standard Fleet',
                    'flights_count' => 0,
                    'minutes'       => 0,
                    'fuel'          => 0,
                    'distance'      => 0,
                ];
            }

            $byType[$typeCode]['flights_count']++;
            $byType[$typeCode]['minutes'] += (int) round(self::toNumeric($p->flight_time));
            $byType[$typeCode]['fuel'] += (int) round(self::toNumeric($p->getRawOriginal('fuel_used')));
            $byType[$typeCode]['distance'] += (int) round(self::toNumeric($p->getRawOriginal('distance')));
            $totalMinutes += (int) round(self::toNumeric($p->flight_time));
        }

        // Sort by flight minutes descending
        uasort($byType, fn($a, $b) => $b['minutes'] <=> $a['minutes']);

        // Palette of Apple Canvas colors
        $colors = [
            '#0071e3', '#34c759', '#ff9500', '#af52de', '#5856d6',
            '#ff2d55', '#00c7be', '#64d2ff', '#ffd60a', '#a2845e'
        ];

        $chartLabels = [];
        $chartHours = [];
        $chartColors = [];
        $idx = 0;

        foreach ($byType as &$t) {
            $t['hours'] = round($t['minutes'] / 60, 1);
            $t['hours_formatted'] = floor($t['minutes'] / 60) . 'h ' . ($t['minutes'] % 60) . 'm';
            $t['percent'] = $totalMinutes > 0 ? round(($t['minutes'] / $totalMinutes) * 100, 1) : 0;
            $t['color'] = $colors[$idx % count($colors)];

            $chartLabels[] = $t['code'];
            $chartHours[] = $t['hours'];
            $chartColors[] = $t['color'];
            $idx++;
        }

        return [
            'list'         => array_values($byType),
            'chart_labels' => $chartLabels,
            'chart_hours'  => $chartHours,
            'chart_colors' => $chartColors,
        ];
    }

    /**
     * Compute monthly flight hours, flight count, and landing rate trends for Chart.js
     */
    public static function getMonthlyStats(User $user, int $monthsCount = 12): array
    {
        $labels = [];
        $hoursData = [];
        $flightsData = [];
        $landingRatesData = [];

        $last = Carbon::now('UTC')->startOfMonth();
        $first = $last->copy()->subMonths(max(0, $monthsCount - 1));
        $end = $last->copy()->addMonth();
        $totals = [];
        // One bounded query instead of counting and summing each month separately.
        $rows = Pirep::where('user_id', $user->id)->where('state', PirepState::ACCEPTED)
            ->whereRaw('COALESCE(submitted_at, created_at) >= ? AND COALESCE(submitted_at, created_at) < ?', [$first, $end])
            ->selectRaw('COALESCE(submitted_at, created_at) as flown_at, flight_time, landing_rate')->toBase()->cursor();
        foreach ($rows as $row) {
            $key = substr($row->flown_at, 0, 7);
            $totals[$key] ??= [0,0,0,0];
            $totals[$key][0]++;
            $totals[$key][1] += (int)$row->flight_time;
            if ($row->landing_rate !== null && $row->landing_rate < 0) {
                $totals[$key][2] += $row->landing_rate;
                $totals[$key][3]++;
            }
        }
        for ($month = $first->copy(); $month->lt($end); $month->addMonth()) {
            [$count,$minutes,$rates,$rateCount] = $totals[$month->format('Y-m')] ?? [0,0,0,0];
            $labels[] = $month->format('M Y');
            $hoursData[] = round($minutes / 60, 1);
            $flightsData[] = $count;
            $landingRatesData[] = $rateCount ? round($rates/$rateCount) : null;
        }
        return [
            'labels'        => $labels,
            'hours'         => $hoursData,
            'flights'       => $flightsData,
            'landing_rates' => $landingRatesData,
        ];
    }

    /**
     * Aggregate distinct routes and coordinates for Leaflet heatmap / great circle map
     */
    public static function getRoutesHeatmapData(User $user): array
    {
        $rawRoutes = Pirep::where('user_id', $user->id)
            ->where('state', PirepState::ACCEPTED)
            ->select('dpt_airport_id', 'arr_airport_id', DB::raw('count(*) as count'))
            ->groupBy('dpt_airport_id', 'arr_airport_id')
            ->get();

        $airportIcaos = collect();
        foreach ($rawRoutes as $r) {
            $airportIcaos->push($r->dpt_airport_id);
            $airportIcaos->push($r->arr_airport_id);
        }
        $airportIcaos = $airportIcaos->unique()->values();

        $airports = Airport::whereIn('id', $airportIcaos)
            ->get()
            ->keyBy('id');

        $mapAirports = [];
        $mapRoutes = [];

        foreach ($rawRoutes as $r) {
            $dpt = $airports->get($r->dpt_airport_id);
            $arr = $airports->get($r->arr_airport_id);

            if ($dpt && $arr && is_numeric($dpt->lat) && is_numeric($dpt->lon) && is_numeric($arr->lat) && is_numeric($arr->lon)) {
                // Register airport markers
                if (!isset($mapAirports[$r->dpt_airport_id])) {
                    $mapAirports[$r->dpt_airport_id] = [
                        'icao'  => $r->dpt_airport_id,
                        'name'  => $dpt->name . ($dpt->city ? ', ' . $dpt->city : ''),
                        'lat'   => (float) $dpt->lat,
                        'lon'   => (float) $dpt->lon,
                        'count' => 0,
                    ];
                }
                if (!isset($mapAirports[$r->arr_airport_id])) {
                    $mapAirports[$r->arr_airport_id] = [
                        'icao'  => $r->arr_airport_id,
                        'name'  => $arr->name . ($arr->city ? ', ' . $arr->city : ''),
                        'lat'   => (float) $arr->lat,
                        'lon'   => (float) $arr->lon,
                        'count' => 0,
                    ];
                }

                $mapAirports[$r->dpt_airport_id]['count'] += (int) $r->count;
                $mapAirports[$r->arr_airport_id]['count'] += (int) $r->count;

                $mapRoutes[] = [
                    'dpt'   => $r->dpt_airport_id,
                    'arr'   => $r->arr_airport_id,
                    'from'  => [(float) $dpt->lat, (float) $dpt->lon],
                    'to'    => [(float) $arr->lat, (float) $arr->lon],
                    'count' => (int) $r->count,
                ];
            }
        }

        return [
            'airports' => array_values($mapAirports),
            'routes'   => $mapRoutes,
        ];
    }
}
