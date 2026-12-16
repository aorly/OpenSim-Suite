<?php

namespace Modules\OpenSimOperations\Http\Controllers\Admin;

use App\Contracts\Controller;
use App\Models\Enums\PirepState;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\OpenSimOperations\Services\PilotPointsService;

class PilotPointsAdminController extends Controller
{
    public function index(PilotPointsService $points)
    {
        $rates = $points->rates();
        $awards = DB::table('jetsgo_pilot_points')->whereNull('revoked_at')->count();
        $pilots = DB::table('jetsgo_pilot_points')->whereNull('revoked_at')->distinct()->count('user_id');
        $latest = DB::table('jetsgo_pilot_points as points')->leftJoin('users', 'users.id', '=', 'points.user_id')
            ->whereNull('points.revoked_at')->select('points.*', 'users.name as pilot_name')
            ->orderByDesc('points.earned_at')->orderByDesc('points.id')->limit(12)->get();
        $waivers = DB::table('jetsgo_point_waivers as w')->join('jetsgo_pilot_points as p', 'p.award_key', '=', 'w.award_key')
            ->leftJoin('users as u', 'u.id', '=', 'w.user_id')->whereNull('w.restored_at')
            ->select('w.*', 'p.id as entry_id', 'p.label', 'p.points', 'u.name as pilot_name')
            ->orderByDesc('w.updated_at')->limit(20)->get();
        $deductions = DB::table('jetsgo_pilot_points as p')->leftJoin('users as u', 'u.id', '=', 'p.user_id')
            ->whereNull('p.revoked_at')->where('p.points', '<', 0)
            ->select('p.*', 'u.name as pilot_name')->orderByDesc('p.earned_at')->limit(20)->get();
        $appeals = DB::table('jetsgo_point_appeals as a')->join('jetsgo_pilot_points as p', 'p.award_key', '=', 'a.award_key')
            ->leftJoin('users as u', 'u.id', '=', 'a.user_id')->where('a.status', 'pending')
            ->select('a.*', 'p.id as entry_id', 'p.label', 'p.points', 'u.name as pilot_name')
            ->orderBy('a.created_at')->limit(30)->get();
        $flagged = \App\Models\Pirep::with('airline')->where('state', PirepState::ACCEPTED)->where('landing_rate', '<', -1200)
            ->whereNotNull('submitted_at')->orderByDesc('submitted_at')
            ->limit(10)->get(['id', 'airline_id', 'flight_number', 'route_code', 'route_leg', 'landing_rate', 'submitted_at']);
        return view('opensimoperations::points.admin', compact('rates', 'awards', 'pilots', 'latest', 'deductions', 'appeals', 'waivers', 'flagged'));
    }

    public function rates(Request $request, PilotPointsService $points)
    {
        $rules = [];
        foreach (PilotPointsService::DEFAULTS as $key => $default) $rules[$key] = 'required|integer|min:0|max:10000';
        $points->saveRates($request->validate($rules));
        return redirect()->route('opensimoperations.admin.points')->with('success', 'Point values saved. Existing awards update during reconciliation.');
    }

    public function reconcile(PilotPointsService $points)
    {
        $points->ensure();
        $ids = DB::table('pireps')->where('state', PirepState::ACCEPTED)->whereNotNull('user_id')->distinct()->pluck('user_id')
            ->merge(DB::table('jetsgo_pilot_points')->distinct()->pluck('user_id'))
            ->merge(DB::table('jetsgo_point_spends')->distinct()->pluck('user_id'))->unique();
        $count = 0;
        foreach ($ids as $id) { $points->syncUser((int) $id); $count++; }
        return redirect()->route('opensimoperations.admin.points')->with('success', 'Reconciled points for '.$count.' pilots.');
    }

    public function waive(Request $request, int $id, PilotPointsService $points)
    {
        $data = $request->validate(['reason' => 'required|string|min:10|max:500']);
        $points->ensure();
        $entry = DB::table('jetsgo_pilot_points')->where('id', $id)->whereNull('revoked_at')->first();
        if (!$entry || (int) $entry->points >= 0) abort(404);
        DB::table('jetsgo_point_waivers')->updateOrInsert(['award_key' => $entry->award_key], [
            'user_id' => $entry->user_id, 'admin_id' => $request->user()->id,
            'reason' => $data['reason'], 'restored_at' => null, 'restored_by' => null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $points->syncUser((int) $entry->user_id);
        return redirect()->route('opensimoperations.admin.points')->with('success', 'Deduction waived and recorded with your reason.');
    }

    public function restore(Request $request, int $id, PilotPointsService $points)
    {
        $points->ensure();
        $entry = DB::table('jetsgo_pilot_points')->where('id', $id)->first();
        if (!$entry) abort(404);
        $changed = DB::table('jetsgo_point_waivers')->where('award_key', $entry->award_key)->whereNull('restored_at')
            ->update(['restored_at' => now(), 'restored_by' => $request->user()->id, 'updated_at' => now()]);
        if (!$changed) abort(404);
        $points->syncUser((int) $entry->user_id);
        return redirect()->route('opensimoperations.admin.points')->with('success', 'Waiver restored. The ledger has been recalculated.');
    }

    public function appeal(Request $request, int $id, PilotPointsService $points)
    {
        $data = $request->validate([
            'decision' => 'required|in:approve,decline',
            'decision_reason' => 'required|string|min:10|max:500',
        ]);
        $points->ensure();
        $pilotId = DB::transaction(function () use ($request, $id, $data) {
            $appeal = DB::table('jetsgo_point_appeals')->where('id', $id)->where('status', 'pending')->lockForUpdate()->first();
            if (!$appeal) abort(404);
            $entry = DB::table('jetsgo_pilot_points')->where('award_key', $appeal->award_key)->first();
            if ($data['decision'] === 'approve' && (!$entry || $entry->revoked_at || (int) $entry->points >= 0)) {
                abort(422, 'This deduction is no longer active. Reconcile the ledger before reviewing it.');
            }
            if ($data['decision'] === 'approve') {
                DB::table('jetsgo_point_waivers')->updateOrInsert(['award_key' => $appeal->award_key], [
                    'user_id' => $appeal->user_id, 'admin_id' => $request->user()->id,
                    'reason' => $data['decision_reason'], 'restored_at' => null, 'restored_by' => null,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            DB::table('jetsgo_point_appeals')->where('id', $id)->update([
                'status' => $data['decision'] === 'approve' ? 'approved' : 'declined',
                'reviewer_id' => $request->user()->id, 'decision_reason' => $data['decision_reason'],
                'decided_at' => now(), 'updated_at' => now(),
            ]);
            return (int) $appeal->user_id;
        });
        if ($data['decision'] === 'approve') $points->syncUser($pilotId);
        return redirect()->route('opensimoperations.admin.points')->with('success', 'Appeal decision recorded.');
    }
}
