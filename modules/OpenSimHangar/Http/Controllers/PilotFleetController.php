<?php
namespace Modules\OpenSimHangar\Http\Controllers;

use App\Models\Aircraft;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\OpenSimCore\Services\FlightAvailability;

final class PilotFleetController
{
    public function index(Request $request, FlightAvailability $availability)
    {
        $request->validate(['q'=>'nullable|string|max:48','local'=>'nullable|boolean']);
        $pilot = $request->user();
        $station = $pilot->curr_airport_id ?: $pilot->home_airport_id;
        $context = $availability->context($pilot);
        $search = trim((string)$request->input('q'));
        $local = $request->boolean('local');
        $fleet = Aircraft::with('subfleet.airline')->whereIn('subfleet_id',$context['allowed'])
            ->when($local, fn($query) => $station ? $query->where('airport_id',$station) : $query->whereRaw('1=0'))
            ->when($search !== '', fn($query) => $query->where(fn($filter) =>
                $filter->where('registration','like',"%$search%")->orWhere('icao','like',"%$search%")
                    ->orWhere('airport_id','like',"%$search%")))
            ->when($station, fn($query) => $query->orderByRaw('CASE WHEN airport_id = ? THEN 0 ELSE 1 END',[$station]))
            ->orderBy('registration')->paginate(18)->withQueryString();

        $seats = Schema::hasTable('jetsgo_fleet_profiles')
            ? DB::table('jetsgo_fleet_profiles')->whereIn('aircraft_id',$fleet->pluck('id'))->pluck('seats','aircraft_id')
            : collect();
        $history = null;
        if (app('router')->has('opensimoperations.index') && Schema::hasColumns('jetsgo_maintenance_jobs',
            ['aircraft_id','kind','status','started_at','completed_at','cancelled_at'])) {
            $history = DB::table('jetsgo_maintenance_jobs')->whereIn('aircraft_id',$fleet->pluck('id'))
                ->whereNull('cancelled_at')->whereIn('status',['completed','in_progress'])
                ->orderByDesc('started_at')->get(['aircraft_id','kind','status','started_at','completed_at'])
                ->groupBy('aircraft_id')->map(fn($jobs) => $jobs->take(5));
        }
        $reasons = [];
        foreach ($fleet as $tail) {
            $reasons[$tail->id] = !$station ? 'Pilot station unknown' : (!$tail->airport_id ? 'Aircraft station unknown'
                : $availability->reason($pilot,$tail,$station,$context));
        }
        return view('opensimhangar::fleet',compact('station','fleet','search','local','seats','reasons','history'));
    }
}
