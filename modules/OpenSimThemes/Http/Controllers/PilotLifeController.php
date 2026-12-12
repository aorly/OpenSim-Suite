<?php
namespace Modules\OpenSimThemes\Http\Controllers;

use App\Models\{Rank,Pirep};
use App\Models\Enums\PirepState;
use Illuminate\Http\Request;
use Modules\OpenSimCore\Services\PilotFleet;

final class PilotLifeController
{
    public function career(Request $request, PilotFleet $fleet)
    {
        $pilot = $request->user();
        $ranks = Rank::orderBy('hours')->orderBy('id')->get();
        $transfers = setting('pilots.count_transfer_hours',false) === true;
        $minutes = (int)$pilot->flight_time + ($transfers ? (int)$pilot->transfer_time : 0);
        $current = $pilot->rank;
        $manual = $current && (!$current->auto_promote || $current->hours*60 > $minutes);
        $next = $manual ? null : $ranks->first(fn($rank) => $rank->auto_promote
            && (!$current || $rank->hours > $current->hours));
        $permitted = $fleet->allowed($pilot);
        $subfleets = \App\Models\Subfleet::whereIn('id',$permitted)->orderBy('name')->get();
        $awards = $pilot->awards;
        return view('opensimthemes::career',compact('pilot','ranks','current','minutes','transfers','manual','next','subfleets','awards'));
    }

    public function statistics(Request $request)
    {
        $period = $request->input('days');
        $days = in_array($period,[7,30,90,'7','30','90'],true) ? (int)$period : 30;
        $now = now('UTC');
        $since = $now->copy()->startOfDay()->subDays($days-1);
        $base = Pirep::query()->where('state',PirepState::ACCEPTED)->whereBetween('submitted_at',[$since,$now])->toBase();
        $totals = (clone $base)->selectRaw('count(*) as sectors, count(distinct user_id) as pilots, sum(flight_time) as minutes, count(distinct aircraft_id) as tails')->first();
        $pilot = $request->user();
        $personal = (clone $base)->where('user_id',$pilot->id)->count();
        $byPilot = (clone $base)->whereNotNull('user_id')->selectRaw('user_id, count(*) as sectors')->groupBy('user_id');
        $position = $personal ? 1 + \Illuminate\Support\Facades\DB::query()->fromSub(clone $byPilot,'standings')->where('sectors','>',$personal)->count() : null;
        $leaders = $byPilot->orderByDesc('sectors')->orderBy('user_id')->limit(10)->get();
        $routes = (clone $base)->whereNotNull('dpt_airport_id')->whereNotNull('arr_airport_id')
            ->selectRaw('dpt_airport_id, arr_airport_id, count(*) as sectors')
            ->groupBy('dpt_airport_id','arr_airport_id')->orderByDesc('sectors')
            ->orderBy('dpt_airport_id')->orderBy('arr_airport_id')->limit(10)->get();
        $counts = (clone $base)->selectRaw('DATE(submitted_at) as day_key, count(*) as sectors')
            ->groupByRaw('DATE(submitted_at)')->pluck('sectors','day_key');
        $series = [];
        for ($date=$since->copy(); $date <= $now; $date->addDay()) {
            $series[$date->toDateString()] = (int)($counts[$date->toDateString()]??0);
        }
        return view('opensimthemes::statistics',compact('days','totals','routes','series','personal','position','leaders','pilot'));
    }
}
