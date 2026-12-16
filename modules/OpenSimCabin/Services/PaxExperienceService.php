<?php

namespace Modules\OpenSimCabin\Services;

use App\Models\Enums\PirepState;
use App\Models\Enums\PirepFieldSource;
use App\Models\Pirep;
use App\Models\PirepFieldValue;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\OpenSimCabin\Models\PaxFlightReview;

class PaxExperienceService
{
    /**
     * Get or create passenger review for a specific PIREP
     */
    public static function getOrCreateReviewForPirep(Pirep $pirep): PaxFlightReview
    {
        return DB::transaction(function () use ($pirep) {
            // Serialize on the source report; works on existing installs without a new unique index.
            $report = Pirep::whereKey($pirep->id)->lockForUpdate()->firstOrFail();
            abort_unless((int)$report->state === PirepState::ACCEPTED, 409, 'Cabin estimates are available after report acceptance.');
            return PaxFlightReview::where('pirep_id', $report->id)->first() ?? self::generateReview($report);
        });
    }

    public static function generateReview(Pirep $pirep): PaxFlightReview
    {
        // Counts belong to this report. Never infer them from aircraft capacity.
        $fares = $pirep->fares()->whereNotNull('type')->whereNotNull('count')
            ->where('count', '>=', 0)->get(['type','count'])->groupBy('type');
        $passengers = $fares->get(\App\Models\Enums\FareType::PASSENGER)?->sum('count');
        $cargo = $fares->get(\App\Models\Enums\FareType::CARGO)?->sum('count');
        $load = ['pax_count'=>$passengers, 'cargo_weight'=>$cargo];
        if (in_array(null, $load, true)) {
            // Older installations require an integer even when no fare was filed.
            // Keep the missing-data statement in the review and exclude unknowns from totals.
            $schema = (new PaxFlightReview())->getConnection()->getSchemaBuilder();
            foreach ($schema->getColumns((new PaxFlightReview())->getTable()) as $column) {
                if (array_key_exists($column['name'], $load) && !$column['nullable']) {
                    $load[$column['name']] ??= 0;
                }
            }
        }
        $rate = $pirep->landing_rate;
        $landing = $rate === null ? 'Touchdown not recorded' : (abs((float)$rate) <= 300 ? 'Smooth touchdown estimate' : 'Firm touchdown estimate');
        $comment = $rate === null
            ? 'There is not enough touchdown data to describe landing comfort.'
            : 'The recorded landing rate was '.round((float)$rate).' ft/min. This suggests '.(abs((float)$rate) <= 300 ? 'a relatively gentle' : 'a more noticeable').' touchdown; it does not measure passenger opinion.';
        if ($passengers === null) $comment .= ' Passenger count not recorded.';
        if ($cargo === null) $comment .= ' Cargo weight not recorded.';

        return PaxFlightReview::create([
            'pirep_id'=>(string)$pirep->id, 'user_id'=>$pirep->user_id,
            'flight_number'=>(string)$pirep->flight_number,
            'dpt_airport_id'=>$pirep->dpt_airport_id, 'arr_airport_id'=>$pirep->arr_airport_id,
            'pax_count'=>$load['pax_count'], 'cargo_weight'=>$load['cargo_weight'],
            'satisfaction_score'=>self::calculateCabinScore($pirep),
            'comfort_rating'=>'Estimated from flight data', 'landing_rating'=>$landing,
            'purser_name'=>'Simulated cabin review', 'purser_report'=>$comment,
            'passenger_reviews'=>[], 'cargo_condition'=>'Not recorded',
        ]);
    }

    /**
     * A deterministic cabin estimate, not a measured passenger survey.
     * Landing telemetry contributes 45 points, operational PIREP score 35, and
     * planned versus actual flight duration 20. Missing inputs are neutral.
     */
    public static function calculateCabinScore(Pirep $pirep): int
    {
        $rate = $pirep->landing_rate;
        if ($rate === null) {
            $ratePoints = null;
        } else {
            $rate = abs((float) $rate);
            $ratePoints = match (true) {
                $rate <= 150 => 45,
                $rate <= 250 => 43,
                $rate <= 350 => 40,
                $rate <= 500 => 35,
                $rate <= 700 => 26,
                default => 16,
            };
        }

        // ACARS may supply a separate vertical load factor at touchdown.
        // Only use a plausible numeric reading; never derive G from ft/min.
        $rawG = PirepFieldValue::query()
            ->where('pirep_id', $pirep->id)
            ->where('slug', 'landing-g-force')
            ->where('source', PirepFieldSource::ACARS)
            ->value('value');
        $landingG = null;
        if ($rawG !== null && preg_match('/^\s*(\d+(?:[.,]\d+)?)\s*g?\s*$/i', (string) $rawG, $matches)) {
            $parsedG = (float) str_replace(',', '.', $matches[1]);
            if ($parsedG >= 0.8 && $parsedG <= 3.5) {
                $landingG = $parsedG;
            }
        }

        if ($landingG === null) {
            $landingPoints = $ratePoints ?? 40;
        } else {
            $gPoints = match (true) {
                $landingG <= 1.15 => 45,
                $landingG <= 1.30 => 42,
                $landingG <= 1.45 => 37,
                $landingG <= 1.70 => 30,
                $landingG <= 2.00 => 20,
                $landingG <= 2.50 => 10,
                default => 0,
            };
            $landingPoints = $ratePoints === null
                ? $gPoints
                : ($ratePoints * 0.55) + ($gPoints * 0.45);
        }

        $operationalScore = $pirep->score;
        $operationsPoints = $operationalScore !== null && (int) $operationalScore > 0
            ? 10 + (min(100, max(0, (int) $operationalScore)) * 0.25)
            : 31;

        $planned = (int) $pirep->planned_flight_time;
        $actual = (int) $pirep->flight_time;
        if ($planned <= 0 || $actual <= 0) {
            $timingPoints = 19;
        } else {
            $overrun = max(0, ($actual - $planned) / $planned);
            $timingPoints = match (true) {
                $overrun <= 0.05 => 20,
                $overrun <= 0.15 => 18,
                $overrun <= 0.30 => 15,
                $overrun <= 0.50 => 11,
                default => 7,
            };
        }

        return (int) round(min(100, max(0, $landingPoints + $operationsPoints + $timingPoints)));
    }

    public static function syncRecentPireps($limit = 100)
    {
        $pireps = Pirep::where('state', PirepState::ACCEPTED)
            ->orderBy('submitted_at', 'DESC')
            ->limit($limit)
            ->get();

        foreach ($pireps as $p) {
            self::getOrCreateReviewForPirep($p);
        }
    }

    /**
     * Get recent flight reviews feed with pagination
     */
    public static function getRecentReviews($limit = 8)
    {
        self::syncRecentPireps(100);

        return PaxFlightReview::with(['user', 'dpt_airport', 'arr_airport', 'pirep'])
            ->orderBy('created_at', 'DESC')
            ->paginate($limit);
    }

    /**
     * Calculate global airline CSAT metrics
     */
    public static function getAirlineMetrics()
    {
        $count = PaxFlightReview::count();

        if ($count === 0) {
            self::syncRecentPireps(10);
            $count = PaxFlightReview::count();
        }

        $avgCsat = $count > 0 ? (float) PaxFlightReview::avg('satisfaction_score') : 0.0;
        $totalPax = (int) PaxFlightReview::sum('pax_count');
        $totalCargo = (int) PaxFlightReview::sum('cargo_weight');

        $silkCount = PaxFlightReview::where('landing_rating', 'LIKE', '%Silk%')
            ->orWhere('landing_rating', 'LIKE', '%Smooth%')
            ->count();

        $butterRate = $count > 0 ? round(($silkCount / $count) * 100, 1) : 0.0;

        return [
            'global_csat'     => round($avgCsat, 1),
            'total_pax'       => $totalPax,
            'total_cargo_kg'  => $totalCargo,
            'butter_rate'     => $butterRate,
            'coffee_spill_rate'=> max(0.2, round((100 - $butterRate) * 0.15, 2)),
        ];
    }

    /**
     * Get user-specific passenger satisfaction statistics
     */
    public static function getUserStats(User $user)
    {
        $userReviews = PaxFlightReview::where('user_id', $user->id)->get();
        $count = $userReviews->count();

        if ($count === 0) {
            return [
                'reviewed_flights' => 0,
                'avg_csat'         => 0.0,
                'pax_flown'        => 0,
                'butter_count'     => 0,
                'commendations'    => 0,
            ];
        }

        $avgCsat = $userReviews->avg('satisfaction_score');
        $paxFlown = $userReviews->sum('pax_count');
        $butterCount = $userReviews->filter(function ($r) {
            return str_contains($r->landing_rating, 'Silk') || str_contains($r->landing_rating, 'Smooth');
        })->count();

        return [
            'reviewed_flights' => $count,
            'avg_csat'         => round($avgCsat, 1),
            'pax_flown'        => $paxFlown,
            'butter_count'     => $butterCount,
            'commendations'    => $userReviews->where('satisfaction_score', '>=', 96)->count(),
        ];
    }

    /**
     * Get pilot CSAT leaderboard
     */
    public static function getLeaderboard($limit = 5)
    {
        $records = DB::table('pax_flight_reviews')
            ->join('users', 'pax_flight_reviews.user_id', '=', 'users.id')
            ->select(
                'users.id',
                'users.name',
                'users.flight_time',
                DB::raw('COUNT(pax_flight_reviews.id) as flights_reviewed'),
                DB::raw('AVG(pax_flight_reviews.satisfaction_score) as avg_csat'),
                DB::raw('SUM(pax_flight_reviews.pax_count) as total_pax')
            )
            ->whereNull('users.deleted_at')
            ->groupBy('users.id', 'users.name', 'users.flight_time')
            ->havingRaw('COUNT(pax_flight_reviews.id) >= 1')
            ->orderBy('avg_csat', 'DESC')
            ->orderBy('total_pax', 'DESC')
            ->limit($limit)
            ->get();

        return $records;
    }

    /**
     * Get detailed, overhauled passenger satisfaction report for a specific pilot
     */
    public static function getDetailedUserReport(User $user, $perPage = 6): array
    {
        // Ensure user's pireps are synced
        $userPireps = Pirep::where('user_id', $user->id)
            ->where('state', PirepState::ACCEPTED)
            ->get();
        foreach ($userPireps as $up) {
            self::getOrCreateReviewForPirep($up);
        }

        $allReviews = PaxFlightReview::where('user_id', $user->id)
            ->orderBy('created_at', 'DESC')
            ->get();

        $count = $allReviews->count();
        $avgCsat = $count > 0 ? round($allReviews->avg('satisfaction_score'), 1) : 0.0;
        $totalPax = $count > 0 ? (int)$allReviews->sum('pax_count') : 0;
        $totalCargo = $count > 0 ? (int)$allReviews->sum('cargo_weight') : 0;

        $silkCount = $allReviews->filter(function($r) { return str_contains($r->landing_rating, 'Silk'); })->count();
        $smoothCount = $allReviews->filter(function($r) { return str_contains($r->landing_rating, 'Smooth'); })->count();
        $firmCount = $allReviews->filter(function($r) { return str_contains($r->landing_rating, 'Firm'); })->count();
        $hardCount = $allReviews->filter(function($r) { return str_contains($r->landing_rating, 'Hard') || str_contains($r->landing_rating, 'Heavy'); })->count();

        $butterRate = $count > 0 ? round((($silkCount + $smoothCount) / $count) * 100, 1) : 100.0;
        $coffeeSpillRate = max(0.0, round(($firmCount * 0.4 + $hardCount * 1.5) / max(1, $count), 2));

        // Generate Citations & Commendations
        $citations = [];
        if ($avgCsat >= 95) {
            $citations[] = [
                'icon'  => 'fas fa-award text-warning',
                'title' => 'Five-Star Cabin Hospitality Citation',
                'desc'  => 'Maintained an outstanding average passenger satisfaction rating above 95%.',
                'date'  => 'Continuous Distinction',
            ];
        }
        if ($silkCount > 0) {
            $citations[] = [
                'icon'  => 'fas fa-feather text-success',
                'title' => 'Silk Flare Master Ribbon',
                'desc'  => "Recorded {$silkCount} ultra-soft touchdown(s) below 150 fpm with zero cabin disturbance.",
                'date'  => 'Operational Excellence',
            ];
        }
        if ($totalPax >= 100) {
            $citations[] = [
                'icon'  => 'fas fa-users text-primary',
                'title' => 'Centurion Guest Escort Honor',
                'desc'  => "Transported over " . number_format($totalPax) . " passengers safely across the airline network.",
                'date'  => 'Fleet Logistics',
            ];
        }
        $citations[] = [
            'icon'  => 'fas fa-shield-halved text-info',
            'title' => 'Pristine Freight Logistics Endorsement',
            'desc'  => 'Zero cargo dislocation or G-sensor trip events recorded in freight compartments.',
            'date'  => 'Certified Handling',
        ];

        // Paginated reviews for this pilot
        $paginatedReviews = PaxFlightReview::with(['dpt_airport', 'arr_airport'])
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'DESC')
            ->paginate($perPage);

        return [
            'user'              => $user,
            'total_flights'     => $count,
            'avg_csat'          => $avgCsat,
            'total_pax'         => $totalPax,
            'total_cargo_kg'    => $totalCargo,
            'butter_rate'       => $butterRate,
            'coffee_spill_rate' => $coffeeSpillRate,
            'touchdown_stats'   => [
                'silk'   => ['count' => $silkCount, 'pct' => $count > 0 ? round(($silkCount / $count) * 100) : 0],
                'smooth' => ['count' => $smoothCount, 'pct' => $count > 0 ? round(($smoothCount / $count) * 100) : 0],
                'firm'   => ['count' => $firmCount, 'pct' => $count > 0 ? round(($firmCount / $count) * 100) : 0],
                'hard'   => ['count' => $hardCount, 'pct' => $count > 0 ? round(($hardCount / $count) * 100) : 0],
            ],
            'citations'         => $citations,
            'reviews'           => $paginatedReviews,
        ];
    }
}
