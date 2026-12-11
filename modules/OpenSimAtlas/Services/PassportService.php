<?php

namespace Modules\OpenSimAtlas\Services;

use App\Models\Airport;
use App\Models\Enums\PirepState;
use App\Models\Enums\UserState;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class PassportService
{
    /**
     * Standard list of 234 sovereign nations and recognized territories
     */
    public static $countries = [
        'AF' => 'Afghanistan', 'AL' => 'Albania', 'DZ' => 'Algeria', 'AS' => 'American Samoa', 'AD' => 'Andorra',
        'AO' => 'Angola', 'AI' => 'Anguilla', 'AQ' => 'Antarctica', 'AG' => 'Antigua and Barbuda', 'AR' => 'Argentina',
        'AM' => 'Armenia', 'AW' => 'Aruba', 'AU' => 'Australia', 'AT' => 'Austria', 'AZ' => 'Azerbaijan',
        'BS' => 'Bahamas', 'BH' => 'Bahrain', 'BD' => 'Bangladesh', 'BB' => 'Barbados', 'BY' => 'Belarus',
        'BE' => 'Belgium', 'BZ' => 'Belize', 'BJ' => 'Benin', 'BM' => 'Bermuda', 'BT' => 'Bhutan',
        'BO' => 'Bolivia', 'BA' => 'Bosnia and Herzegovina', 'BW' => 'Botswana', 'BR' => 'Brazil', 'IO' => 'British Indian Ocean Territory',
        'VG' => 'British Virgin Islands', 'BN' => 'Brunei', 'BG' => 'Bulgaria', 'BF' => 'Burkina Faso', 'BI' => 'Burundi',
        'KH' => 'Cambodia', 'CM' => 'Cameroon', 'CA' => 'Canada', 'CV' => 'Cape Verde', 'KY' => 'Cayman Islands',
        'CF' => 'Central African Republic', 'TD' => 'Chad', 'CL' => 'Chile', 'CN' => 'China', 'CX' => 'Christmas Island',
        'CC' => 'Cocos Islands', 'CO' => 'Colombia', 'KM' => 'Comoros', 'CK' => 'Cook Islands', 'CR' => 'Costa Rica',
        'HR' => 'Croatia', 'CU' => 'Cuba', 'CW' => 'Curacao', 'CY' => 'Cyprus', 'CZ' => 'Czech Republic',
        'CD' => 'Democratic Republic of the Congo', 'DK' => 'Denmark', 'DJ' => 'Djibouti', 'DM' => 'Dominica', 'DO' => 'Dominican Republic',
        'TL' => 'East Timor', 'EC' => 'Ecuador', 'EG' => 'Egypt', 'SV' => 'El Salvador', 'GQ' => 'Equatorial Guinea',
        'ER' => 'Eritrea', 'EE' => 'Estonia', 'ET' => 'Ethiopia', 'FK' => 'Falkland Islands', 'FO' => 'Faroe Islands',
        'FJ' => 'Fiji', 'FI' => 'Finland', 'FR' => 'France', 'PF' => 'French Polynesia', 'GA' => 'Gabon',
        'GM' => 'Gambia', 'GE' => 'Georgia', 'DE' => 'Germany', 'GH' => 'Ghana', 'GI' => 'Gibraltar',
        'GR' => 'Greece', 'GL' => 'Greenland', 'GD' => 'Grenada', 'GU' => 'Guam', 'GT' => 'Guatemala',
        'GG' => 'Guernsey', 'GN' => 'Guinea', 'GW' => 'Guinea-Bissau', 'GY' => 'Guyana', 'HT' => 'Haiti',
        'HN' => 'Honduras', 'HK' => 'Hong Kong', 'HU' => 'Hungary', 'IS' => 'Iceland', 'IN' => 'India',
        'ID' => 'Indonesia', 'IR' => 'Iran', 'IQ' => 'Iraq', 'IE' => 'Ireland', 'IM' => 'Isle of Man',
        'IL' => 'Israel', 'IT' => 'Italy', 'CI' => 'Ivory Coast', 'JM' => 'Jamaica', 'JP' => 'Japan',
        'JE' => 'Jersey', 'JO' => 'Jordan', 'KZ' => 'Kazakhstan', 'KE' => 'Kenya', 'KI' => 'Kiribati',
        'XK' => 'Kosovo', 'KW' => 'Kuwait', 'KG' => 'Kyrgyzstan', 'LA' => 'Laos', 'LV' => 'Latvia',
        'LB' => 'Lebanon', 'LS' => 'Lesotho', 'LR' => 'Liberia', 'LY' => 'Libya', 'LI' => 'Liechtenstein',
        'LT' => 'Lithuania', 'LU' => 'Luxembourg', 'MO' => 'Macau', 'MK' => 'North Macedonia', 'MG' => 'Madagascar',
        'MW' => 'Malawi', 'MY' => 'Malaysia', 'MV' => 'Maldives', 'ML' => 'Mali', 'MT' => 'Malta',
        'MH' => 'Marshall Islands', 'MR' => 'Mauritania', 'MU' => 'Mauritius', 'YT' => 'Mayotte', 'MX' => 'Mexico',
        'FM' => 'Micronesia', 'MD' => 'Moldova', 'MC' => 'Monaco', 'MN' => 'Mongolia', 'ME' => 'Montenegro',
        'MS' => 'Montserrat', 'MA' => 'Morocco', 'MZ' => 'Mozambique', 'MM' => 'Myanmar', 'NA' => 'Namibia',
        'NR' => 'Nauru', 'NP' => 'Nepal', 'NL' => 'Netherlands', 'NC' => 'New Caledonia', 'NZ' => 'New Zealand',
        'NI' => 'Nicaragua', 'NE' => 'Niger', 'NG' => 'Nigeria', 'NU' => 'Niue', 'NF' => 'Norfolk Island',
        'KP' => 'North Korea', 'MP' => 'Northern Mariana Islands', 'NO' => 'Norway', 'OM' => 'Oman', 'PK' => 'Pakistan',
        'PW' => 'Palau', 'PS' => 'Palestine', 'PA' => 'Panama', 'PG' => 'Papua New Guinea', 'PY' => 'Paraguay',
        'PE' => 'Peru', 'PH' => 'Philippines', 'PL' => 'Poland', 'PT' => 'Portugal', 'PR' => 'Puerto Rico',
        'QA' => 'Qatar', 'CG' => 'Republic of the Congo', 'RO' => 'Romania', 'RU' => 'Russia', 'RW' => 'Rwanda',
        'BL' => 'Saint Barthelemy', 'SH' => 'Saint Helena', 'KN' => 'Saint Kitts and Nevis', 'LC' => 'Saint Lucia', 'MF' => 'Saint Martin',
        'PM' => 'Saint Pierre and Miquelon', 'VC' => 'Saint Vincent and the Grenadines', 'WS' => 'Samoa', 'SM' => 'San Marino', 'ST' => 'Sao Tome and Principe',
        'SA' => 'Saudi Arabia', 'SN' => 'Senegal', 'RS' => 'Serbia', 'SC' => 'Seychelles', 'SL' => 'Sierra Leone',
        'SG' => 'Singapore', 'SX' => 'Sint Maarten', 'SK' => 'Slovakia', 'SI' => 'Slovenia', 'SB' => 'Solomon Islands',
        'SO' => 'Somalia', 'ZA' => 'South Africa', 'KR' => 'South Korea', 'SS' => 'South Sudan', 'ES' => 'Spain',
        'LK' => 'Sri Lanka', 'SD' => 'Sudan', 'SR' => 'Suriname', 'SJ' => 'Svalbard and Jan Mayen', 'SZ' => 'Eswatini',
        'SE' => 'Sweden', 'CH' => 'Switzerland', 'SY' => 'Syria', 'TW' => 'Taiwan', 'TJ' => 'Tajikistan',
        'TZ' => 'Tanzania', 'TH' => 'Thailand', 'TG' => 'Togo', 'TK' => 'Tokelau', 'TO' => 'Tonga',
        'TT' => 'Trinidad and Tobago', 'TN' => 'Tunisia', 'TR' => 'Turkey', 'TM' => 'Turkmenistan', 'TC' => 'Turks and Caicos Islands',
        'TV' => 'Tuvalu', 'VI' => 'U.S. Virgin Islands', 'UG' => 'Uganda', 'UA' => 'Ukraine', 'AE' => 'United Arab Emirates',
        'GB' => 'United Kingdom', 'US' => 'United States', 'UY' => 'Uruguay', 'UZ' => 'Uzbekistan', 'VU' => 'Vanuatu',
        'VA' => 'Vatican City', 'VE' => 'Venezuela', 'VN' => 'Vietnam', 'WF' => 'Wallis and Futuna', 'EH' => 'Western Sahara',
        'YE' => 'Yemen', 'ZM' => 'Zambia', 'ZW' => 'Zimbabwe'
    ];

    /**
     * Resolve English Country Name from 2-letter ISO code
     */
    public static function getCountryName(?string $code): string
    {
        $code = strtoupper(trim($code ?? ''));
        return self::$countries[$code] ?? ($code ?: 'Unknown');
    }

    /**
     * Get Flag Image URL (local PNG or fallback)
     */
    public static function getFlagUrl(?string $code): string
    {
        $code = strtolower(trim($code ?? ''));
        if (!$code) {
            $code = 'un';
        }

        return "https://cdn.jsdelivr.net/gh/lipis/flag-icons@7.2.3/flags/4x3/{$code}.svg";
    }

    /**
     * Compute full telemetry and passport intelligence for a pilot
     */
    public static function getPassportData(User $user): array
    {
        return Cache::remember("opensim_passport_v1_{$user->id}", 120, function () use ($user) {
            // 1. Fetch all accepted flight logs
            $pireps = Pirep::where('user_id', $user->id)
                ->where('state', PirepState::ACCEPTED)
                ->with(['dpt_airport', 'arr_airport'])
                ->orderBy('submitted_at', 'asc')
                ->get();

            // 2. Flight Time & Distance Telemetry
            $flightMinutes = (int) ($user->flight_time ?? $pireps->sum('flight_time'));
            $hours = floor($flightMinutes / 60);
            $mins = $flightMinutes % 60;
            $flightTimeFormatted = "{$hours}h {$mins}m";

            $distances = $pireps->filter(fn ($report) => is_numeric($report->getRawOriginal('distance')));
            $totalDistanceFormatted = $distances->isEmpty() ? 'Not recorded'
                : number_format(round($distances->sum(fn ($report) => $report->distance->toUnit('nmi')))).' nmi';

            // 3. Airports Visited
            $visitedAptCounts = [];
            foreach ($pireps as $p) {
                if ($p->arr_airport_id) {
                    $arrId = strtoupper($p->arr_airport_id);
                    $visitedAptCounts[$arrId] = ($visitedAptCounts[$arrId] ?? 0) + 1;
                }
                if ($p->dpt_airport_id) {
                    $dptId = strtoupper($p->dpt_airport_id);
                    if (!isset($visitedAptCounts[$dptId])) {
                        $visitedAptCounts[$dptId] = 1;
                    }
                }
            }

            $airportModels = Airport::whereIn('id', array_keys($visitedAptCounts))->get();
            $airportsGeoList = [];
            foreach ($airportModels as $apt) {
                $airportsGeoList[] = [
                    'icao'    => $apt->id,
                    'name'    => $apt->name,
                    'city'    => $apt->location ?? ($apt->city ?? ''),
                    'country' => strtoupper($apt->country ?? ''),
                    'lat'     => (float) $apt->lat,
                    'lon'     => (float) $apt->lon,
                    'visits'  => $visitedAptCounts[$apt->id] ?? 1,
                ];
            }
            $airportsVisitedCount = count($visitedAptCounts);

            // 4. Visited Countries Intelligence
            $visitedCountries = [];
            foreach ($pireps as $p) {
                $arrApt = $p->arr_airport;
                if ($arrApt && filled($arrApt->country)) {
                    $code = strtoupper(trim($arrApt->country));
                    if (!isset($visitedCountries[$code])) {
                        $visitedCountries[$code] = [
                            'code'           => $code,
                            'name'           => self::getCountryName($code),
                            'flag'           => self::getFlagUrl($code),
                            'flights'        => 0,
                            'first_visited'  => $p->submitted_at ? $p->submitted_at->format('d M Y') : 'Logged',
                            'last_visited'   => $p->submitted_at ? $p->submitted_at->format('d M Y') : 'Logged',
                        ];
                    }
                    $visitedCountries[$code]['flights']++;
                    if ($p->submitted_at) {
                        $visitedCountries[$code]['last_visited'] = $p->submitted_at->format('d M Y');
                    }
                }
            }

            // Also ensure departure country of origin is acknowledged
            foreach ($pireps as $p) {
                $dptApt = $p->dpt_airport;
                if ($dptApt && filled($dptApt->country)) {
                    $code = strtoupper(trim($dptApt->country));
                    if (!isset($visitedCountries[$code])) {
                        $visitedCountries[$code] = [
                            'code'           => $code,
                            'name'           => self::getCountryName($code),
                            'flag'           => self::getFlagUrl($code),
                            'flights'        => 1,
                            'first_visited'  => $p->submitted_at ? $p->submitted_at->format('d M Y') : 'Logged',
                            'last_visited'   => $p->submitted_at ? $p->submitted_at->format('d M Y') : 'Logged',
                        ];
                    }
                }
            }

            // World Coverage Metrics (based on 234 sovereign/recognized countries)
            $totalCountriesCount = count(self::$countries); // 234
            $visitedCountriesCount = count($visitedCountries);
            $worldCoveragePercent = $totalCountriesCount > 0 ? round(($visitedCountriesCount / $totalCountriesCount) * 100) : 0;

            // 5. Top 5 Visited Countries
            uasort($visitedCountries, function ($a, $b) {
                return $b['flights'] <=> $a['flights'];
            });
            $topVisitedCountries = array_slice($visitedCountries, 0, 5, true);

            // 6. Recommended Destinations (Unvisited Countries in Flight Timetable)
            $scheduledArrAirports = app(\Modules\OpenSimCore\Services\OperatingCalendar::class)->apply(Flight::query())
                ->with('arr_airport')
                ->get()
                ->pluck('arr_airport')
                ->filter();

            $scheduledCountries = [];
            foreach ($scheduledArrAirports as $apt) {
                if (filled($apt->country)) {
                    $c = strtoupper(trim($apt->country));
                    $scheduledCountries[$c] = true;
                }
            }

            $unvisitedScheduled = array_diff(array_keys($scheduledCountries), array_keys($visitedCountries));

            $recommendedDestinations = [];
            foreach (array_slice($unvisitedScheduled, 0, 5) as $uCode) {
                $recommendedDestinations[] = [
                    'code'       => $uCode,
                    'name'       => self::getCountryName($uCode),
                    'flag'       => self::getFlagUrl($uCode),
                    'search_url' => route('frontend.flights.index') . '?search=' . urlencode($uCode),
                ];
            }

            // 7. Rival of the Week
            $pilotsLeaderboard = User::where('state', UserState::ACTIVE)
                ->orderBy('flight_time', 'desc')
                ->get(['id', 'name', 'flight_time']);

            $rivalData = [
                'has_rival' => false,
                'message'   => "No rival available this week! You're either at the top or not yet ranked. Keep flying to enter the leaderboard and see who's just ahead of you.",
            ];

            $userIndex = $pilotsLeaderboard->search(function ($pilot) use ($user) {
                return (int)$pilot->id === (int)$user->id;
            });

            if ($userIndex !== false && $userIndex > 0) {
                $rival = $pilotsLeaderboard->get($userIndex - 1);
                $diffMinutes = max(0, (int)$rival->flight_time - (int)$user->flight_time);
                $diffHours = round($diffMinutes / 60, 1);
                $rivalData = [
                    'has_rival'    => true,
                    'rival_id'     => $rival->id,
                    'rival_name'   => $rival->name_private,
                    'diff_hours'   => $diffHours,
                    'diff_minutes' => $diffMinutes,
                    'rank'         => $userIndex + 1,
                    'rival_rank'   => $userIndex,
                ];
            }

            // 8. Rare Destinations (10 Least Frequently Flown Destinations)
            $allActiveArrApts = app(\Modules\OpenSimCore\Services\OperatingCalendar::class)->apply(Flight::query())
                ->pluck('arr_airport_id')
                ->filter()
                ->unique()
                ->values();

            $rareAptModels = Airport::whereIn('id', $allActiveArrApts)->get();
            $pirepArrCounts = Pirep::where('state', PirepState::ACCEPTED)
                ->selectRaw('arr_airport_id, count(*) as cnt')
                ->groupBy('arr_airport_id')
                ->pluck('cnt', 'arr_airport_id')
                ->toArray();

            $rareDestinations = $rareAptModels->map(function ($apt) use ($pirepArrCounts) {
                $count = $pirepArrCounts[$apt->id] ?? 0;
                $cCode = strtoupper(trim($apt->country ?? ''));
                return [
                    'icao'       => $apt->id,
                    'name'       => $apt->name,
                    'country'    => $cCode,
                    'flag'       => self::getFlagUrl($cCode),
                    'count'      => $count,
                    'search_url' => route('frontend.flights.index') . '?search=' . urlencode($apt->id),
                ];
            })->sortBy('count')->take(10)->values()->toArray();

            // 9. Master Flags Grid (All 234 Countries)
            $allCountriesGrid = [];
            foreach (self::$countries as $cCode => $cName) {
                $isVisited = isset($visitedCountries[$cCode]);
                $flightsCount = $isVisited ? $visitedCountries[$cCode]['flights'] : 0;
                $allCountriesGrid[] = [
                    'code'          => $cCode,
                    'name'          => $cName,
                    'flag'          => self::getFlagUrl($cCode),
                    'is_visited'    => $isVisited,
                    'flights'       => $flightsCount,
                    'first_visited' => $isVisited ? $visitedCountries[$cCode]['first_visited'] : null,
                    'last_visited'  => $isVisited ? $visitedCountries[$cCode]['last_visited'] : null,
                ];
            }

            return [
                'pilot'                    => $user,
                'world_coverage'           => $worldCoveragePercent,
                'flight_time'              => $flightTimeFormatted,
                'total_distance'           => $totalDistanceFormatted,
                'airports_visited_count'   => $airportsVisitedCount,
                'airports_geo_list'        => $airportsGeoList,
                'visited_countries'        => $visitedCountries,
                'visited_countries_count'  => $visitedCountriesCount,
                'total_countries_count'    => $totalCountriesCount,
                'top_visited_countries'    => $topVisitedCountries,
                'recommended_destinations' => $recommendedDestinations,
                'rival'                    => $rivalData,
                'rare_destinations'        => $rareDestinations,
                'countries_grid'           => $allCountriesGrid,
            ];
        });
    }
}
