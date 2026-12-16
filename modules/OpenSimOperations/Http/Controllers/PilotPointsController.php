<?php

namespace Modules\OpenSimOperations\Http\Controllers;

use App\Contracts\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Modules\OpenSimOperations\Services\PilotPointsService;

class PilotPointsController extends Controller
{
    private const WALLET_ONLY = ['jumpseat', 'aircraft_transfer'];

    public function index(Request $request, PilotPointsService $points)
    {
        $points->ensure();
        $rates = $points->rates();
        $pilot = $request->user();
        if ($pilot) $points->syncUser($pilot->id);
        $period = $request->query('period', 'month');
        if (!in_array($period, ['month', 'season', 'year', 'all'], true)) $period = 'month';
        $category = $request->query('category', 'all');
        if (!in_array($category, ['all', 'flight_time', 'landing', 'hard_landing', 'fuel_efficiency', 'assignment', 'mission', 'tour', 'event', 'discovery', 'consistency', 'commitment', 'no_show'], true)) $category = 'all';
        $query = DB::table('jetsgo_pilot_points')->whereNull('revoked_at')->whereNotIn('category', self::WALLET_ONLY);
        if ($period === 'month') $query->where('earned_at', '>=', now()->startOfMonth());
        if ($period === 'season') {
            $year = now()->year;
            $summerStart = Carbon::create($year, 3, 31)->startOfWeek(Carbon::SUNDAY);
            $winterStart = Carbon::create($year, 10, 31)->startOfWeek(Carbon::SUNDAY);
            if (now()->lt($summerStart)) {
                $query->where('earned_at', '>=', Carbon::create($year - 1, 10, 31)->startOfWeek(Carbon::SUNDAY))->where('earned_at', '<', $summerStart);
            } elseif (now()->lt($winterStart)) {
                $query->where('earned_at', '>=', $summerStart)->where('earned_at', '<', $winterStart);
            } else {
                $query->where('earned_at', '>=', $winterStart)->where('earned_at', '<', Carbon::create($year + 1, 3, 31)->startOfWeek(Carbon::SUNDAY));
            }
        }
        if ($period === 'year') $query->where('earned_at', '>=', now()->startOfYear());
        if ($category !== 'all') $query->where('category', $category);
        $leaders = (clone $query)->join('users', 'users.id', '=', 'jetsgo_pilot_points.user_id')
            ->select('users.id', 'users.name', DB::raw('SUM(jetsgo_pilot_points.points) as total'), DB::raw('COUNT(jetsgo_pilot_points.id) as activities'))
            ->groupBy('users.id', 'users.name')->orderByDesc('total')->orderBy('users.name')->limit(50)->get();
        $myTotal = $pilot ? (int) (clone $query)->where('user_id', $pilot->id)->sum('points') : 0;
        $allTime = $pilot ? (int) DB::table('jetsgo_pilot_points')->where('user_id', $pilot->id)->whereNull('revoked_at')
            ->whereNotIn('category', self::WALLET_ONLY)->sum('points') : 0;
        $balance = $pilot ? (int) DB::table('jetsgo_pilot_points')->where('user_id', $pilot->id)->whereNull('revoked_at')->sum('points') : 0;
        $spent = $pilot ? abs((int) DB::table('jetsgo_pilot_points')->where('user_id', $pilot->id)->whereNull('revoked_at')
            ->whereIn('category', self::WALLET_ONLY)->sum('points')) : 0;
        $history = $pilot ? DB::table('jetsgo_pilot_points')->where('user_id', $pilot->id)
            ->whereNull('revoked_at')
            ->orderByDesc('earned_at')->orderByDesc('id')->limit(30)->get() : collect();
        $appeals = $pilot ? DB::table('jetsgo_point_appeals')->where('user_id', $pilot->id)
            ->whereIn('award_key', $history->pluck('award_key'))->get()->keyBy('award_key') : collect();

        if ($request->wantsJson() || $request->boolean('preview_data')) {
            $historyItems = $history->map(function ($row) use ($appeals) {
                $appeal = $appeals->get($row->award_key);
                return [
                    'id' => $row->id,
                    'award_key' => $row->award_key,
                    'category' => $row->category,
                    'category_label' => ucwords(str_replace('_', ' ', $row->category)),
                    'label' => $row->label,
                    'points' => (int) $row->points,
                    'earned_at' => $row->earned_at ? Carbon::parse($row->earned_at)->format('d M Y') : null,
                    'pirep_id' => $row->pirep_id,
                    'is_wallet_only' => in_array($row->category, self::WALLET_ONLY, true),
                    'appeal' => $appeal ? [
                        'status' => $appeal->status,
                        'reason' => $appeal->reason,
                        'decision_reason' => $appeal->decision_reason,
                    ] : null,
                ];
            })->values()->all();

            $leaderItems = $leaders->map(function ($leader, $index) use ($pilot) {
                return [
                    'rank' => $index + 1,
                    'user_id' => $leader->id,
                    'name' => $leader->name,
                    'total' => (int) $leader->total,
                    'activities' => (int) $leader->activities,
                    'is_current_user' => $pilot ? (int) $leader->id === (int) $pilot->id : false,
                ];
            })->values()->all();

            return response()->json([
                'pilot' => $pilot ? [
                    'id' => $pilot->id,
                    'name' => $pilot->name,
                    'name_private' => $pilot->name_private ?? $pilot->name,
                    'ident' => $pilot->ident ?? ('JGO' . str_pad($pilot->id, 4, '0', STR_PAD_LEFT)),
                ] : null,
                'period' => $period,
                'category' => $category,
                'my_total' => $myTotal,
                'all_time' => $allTime,
                'balance' => $balance,
                'spent' => $spent,
                'rates' => $rates,
                'leaders' => $leaderItems,
                'history' => $historyItems,
                'csrf_token' => function_exists('csrf_token') && app()->bound('session') ? csrf_token() : null,
            ]);
        }

        return view('opensimoperations::points.index', compact('pilot', 'period', 'category', 'leaders', 'myTotal', 'allTime', 'balance', 'spent', 'history', 'appeals', 'rates'));
    }

    public function appeal(Request $request, int $id, PilotPointsService $points)
    {
        $data = $request->validate(['reason' => 'required|string|min:20|max:1000']);
        $points->ensure();
        $entry = DB::table('jetsgo_pilot_points')->where('id', $id)->where('user_id', $request->user()->id)
            ->whereNull('revoked_at')->where('points', '<', 0)->first();
        if (!$entry) abort(404);
        if (DB::table('jetsgo_point_appeals')->where('award_key', $entry->award_key)->exists()) {
            if ($request->wantsJson() || $request->boolean('preview_data')) {
                return response()->json([
                    'success' => true,
                    'message' => 'A review has already been recorded for this deduction.',
                ]);
            }
            return redirect()->route('opensimoperations.points')->with('success', 'A review has already been recorded for this deduction.');
        }
        DB::table('jetsgo_point_appeals')->insert([
            'award_key' => $entry->award_key, 'user_id' => $request->user()->id,
            'reason' => $data['reason'], 'status' => 'pending',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        if ($request->wantsJson() || $request->boolean('preview_data')) {
            return response()->json([
                'success' => true,
                'message' => 'Your deduction review request has been sent to operations.',
            ]);
        }

        return redirect()->route('opensimoperations.points')->with('success', 'Your deduction review request has been sent to operations.');
    }
}
