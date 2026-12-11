<?php

namespace Modules\OpenSimCabin\Http\Controllers;

use App\Contracts\Controller;
use App\Models\Pirep;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\OpenSimCabin\Services\PaxExperienceService;

class PaxExperienceController extends Controller
{
    private function privateName(string $fullName): string
    {
        $parts = preg_split('/\s+/', trim($fullName)) ?: [];
        if (count($parts) <= 1) {
            return $parts[0] ?? 'Pilot';
        }
        return $parts[0].' '.mb_substr(end($parts), 0, 1).'.';
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            if ($request->boolean('preview_data') && $request->expectsJson()) {
                return response()->json(['message' => 'Sign in to view passenger experience.'], 401);
            }
            return redirect()->route('login');
        }

        $metrics = PaxExperienceService::getAirlineMetrics();
        $reviews = PaxExperienceService::getRecentReviews(8);
        $userStats = PaxExperienceService::getUserStats($user);
        $leaderboard = PaxExperienceService::getLeaderboard(5);

        if ($request->boolean('preview_data') && $request->expectsJson()) {
            return response()->json([
                'pilot' => [
                    'id' => $user->id,
                    'name' => $user->name_private,
                    'ident' => $user->ident,
                ],
                'metrics' => $metrics,
                'user_stats' => $userStats,
                'leaderboard' => collect($leaderboard)->map(fn ($row) => [
                    'id' => $row->id,
                    'name' => $this->privateName((string) $row->name),
                    'flights_reviewed' => (int) $row->flights_reviewed,
                    'avg_csat' => round((float) $row->avg_csat, 1),
                    'total_pax' => (int) $row->total_pax,
                ])->values(),
                'recent_reviews' => collect($reviews->items())->map(fn ($rev) => [
                    'id' => $rev->id,
                    'pirep_id' => $rev->pirep_id,
                    'can_open_debrief' => ((int) $rev->user_id === (int) $user->id || $user->hasRole('admin')),
                    'pilot_id' => $rev->user_id,
                    'pilot_name' => $rev->user?->name_private ?? 'Pilot',
                    'flight_number' => $rev->flight_number,
                    'departure' => $rev->dpt_airport_id,
                    'arrival' => $rev->arr_airport_id,
                    'satisfaction_score' => (int) $rev->satisfaction_score,
                    'comfort_rating' => $rev->comfort_rating,
                    'landing_rating' => $rev->landing_rating,
                    'pax_count' => (int) $rev->pax_count,
                    'cargo_weight' => (int) $rev->cargo_weight,
                    'purser_name' => $rev->purser_name,
                    'purser_report' => $rev->purser_report,
                    'created_at' => $rev->created_at?->format('d M Y'),
                ])->values(),
            ])->header('Cache-Control', 'private, no-store');
        }

        $viewName = 'paxexperience::index';

        return view($viewName, [
            'metrics'     => $metrics,
            'reviews'     => $reviews,
            'userStats'   => $userStats,
            'leaderboard' => $leaderboard,
            'user'        => $user,
        ]);
    }

    public function showFlight($pirepId)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $pirep = Pirep::with(['user', 'dpt_airport', 'arr_airport', 'aircraft'])->where('id', $pirepId)->first();
        if (!$pirep) {
            flash()->error('Flight debrief not found.');
            return redirect()->route('paxexperience.index');
        }

        abort_unless((int)$pirep->user_id === (int)Auth::id() || Auth::user()->hasRole('admin'), 403);
        $review = PaxExperienceService::getOrCreateReviewForPirep($pirep);

        $viewName = 'paxexperience::show';

        if (view()->exists($viewName)) {
            return view($viewName, [
                'pirep'  => $pirep,
                'review' => $review,
                'user'   => $user,
            ]);
        }

        return redirect()->route('paxexperience.index');
    }

    public function apiFlight($pirepId)
    {
        $pirep = Pirep::where('id', $pirepId)->first();
        if (!$pirep) {
            return response()->json(['error' => 'Not found'], 404);
        }

        abort_unless((int)$pirep->user_id === (int)Auth::id() || Auth::user()->hasRole('admin'), 403);
        $review = PaxExperienceService::getOrCreateReviewForPirep($pirep);

        return response()->json([
            'flight_number'      => $review->flight_number,
            'route'              => "{$review->dpt_airport_id} - {$review->arr_airport_id}",
            'landing_rate'       => $pirep->landing_rate,
            'satisfaction_score' => $review->satisfaction_score,
            'comfort_rating'     => $review->comfort_rating,
            'landing_rating'     => $review->landing_rating,
            'purser_name'        => $review->purser_name,
            'purser_report'      => $review->purser_report,
            'cargo_condition'    => $review->cargo_condition,
            'passenger_reviews'  => $review->passenger_reviews,
        ]);
    }

    /**
     * Display the comprehensive, overhauled Per-User Passenger Experience Report
     */
    public function pilotReport(Request $request, $userId = null)
    {
        $viewer = Auth::user();
        if (!$viewer) {
            if ($request->boolean('preview_data') && $request->expectsJson()) {
                return response()->json(['message' => 'Sign in to view passenger experience report.'], 401);
            }
            return redirect()->route('login');
        }

        $targetUser = $userId ? User::find($userId) : $viewer;
        if (!$targetUser) {
            if ($request->boolean('preview_data') && $request->expectsJson()) {
                return response()->json(['message' => 'Pilot not found.'], 404);
            }
            flash()->error('Pilot not found.');
            return redirect()->route('paxexperience.index');
        }

        $reportData = PaxExperienceService::getDetailedUserReport($targetUser, 6);
        $reportData['is_own_report'] = ((int)$viewer->id === (int)$targetUser->id);

        if ($request->boolean('preview_data') && $request->expectsJson()) {
            $paginated = $reportData['reviews'];
            return response()->json([
                'pilot' => [
                    'id' => $targetUser->id,
                    'name' => $targetUser->name_private,
                    'ident' => $targetUser->ident,
                ],
                'is_own_report' => $reportData['is_own_report'],
                'total_flights' => $reportData['total_flights'],
                'avg_csat' => $reportData['total_flights'] > 0 ? $reportData['avg_csat'] : null,
                'total_pax' => $reportData['total_pax'],
                'total_cargo_kg' => $reportData['total_cargo_kg'],
                'butter_rate' => $reportData['total_flights'] > 0 ? $reportData['butter_rate'] : null,
                'coffee_spill_rate' => $reportData['total_flights'] > 0 ? $reportData['coffee_spill_rate'] : null,
                'touchdown_stats' => $reportData['touchdown_stats'],
                'citations' => collect($reportData['citations'])->map(fn ($c) => [
                    'title' => $c['title'],
                    'desc' => $c['desc'],
                    'date' => $c['date'],
                ])->values(),
                'reviews' => collect($paginated->items())->map(fn ($rev) => [
                    'id' => $rev->id,
                    'pirep_id' => $rev->pirep_id,
                    'can_open_debrief' => ((int) $rev->user_id === (int) $viewer->id || $viewer->hasRole('admin')),
                    'flight_number' => $rev->flight_number,
                    'departure' => $rev->dpt_airport_id,
                    'arrival' => $rev->arr_airport_id,
                    'satisfaction_score' => (int) $rev->satisfaction_score,
                    'comfort_rating' => $rev->comfort_rating,
                    'landing_rating' => $rev->landing_rating,
                    'pax_count' => (int) $rev->pax_count,
                    'cargo_weight' => (int) $rev->cargo_weight,
                    'purser_name' => $rev->purser_name,
                    'purser_report' => $rev->purser_report,
                    'passenger_reviews' => is_array($rev->passenger_reviews) ? $rev->passenger_reviews : [],
                    'created_at' => $rev->created_at?->format('d M Y'),
                ])->values(),
                'page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'total' => $paginated->total(),
            ])->header('Cache-Control', 'private, no-store');
        }

        $viewName = 'paxexperience::pilot_report';

        return view($viewName, $reportData);
    }
}
