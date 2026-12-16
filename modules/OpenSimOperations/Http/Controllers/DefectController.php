<?php
namespace Modules\OpenSimOperations\Http\Controllers;
use App\Contracts\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\OpenSimOperations\Services\DefectService;

class DefectController extends Controller
{
    public function index(Request $request, DefectService $service)
    {
        $service->ensure();
        $reports = DB::table('jetsgo_defect_reports')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->paginate(15);

        if ($request->wantsJson() || $request->boolean('preview_data')) {
            return response()->json([
                'reports' => $reports->items(),
                'pagination' => [
                    'current_page' => $reports->currentPage(),
                    'last_page' => $reports->lastPage(),
                    'total' => $reports->total(),
                ],
            ]);
        }

        return view('opensimoperations::maintenance.defects', compact('reports'));
    }

    public function create(Request $request, DefectService $service)
    {
        $request->validate(['pirep_id' => 'nullable|string|max:100']);
        $service->ensure();
        $flights = $service->pilotFlights($request->user()->id)->orderByDesc('submitted_at')->take(50)->get();
        $selected = $request->input('pirep_id');
        if ($selected && !$flights->contains('id', $selected)) {
            $flights->prepend($service->pilotFlights($request->user()->id)->where('id', $selected)->firstOrFail());
        }
        $requestKey = old('request_key') ?: (string) Str::uuid();

        if ($request->wantsJson() || $request->boolean('preview_data')) {
            $flightItems = $flights->map(function ($f) {
                return [
                    'id' => $f->id,
                    'flight_number' => $f->flight_number ?? $f->ident,
                    'ident' => $f->ident,
                    'dpt_airport_id' => $f->dpt_airport_id,
                    'arr_airport_id' => $f->arr_airport_id,
                    'aircraft_id' => $f->aircraft_id,
                    'aircraft_registration' => optional($f->aircraft)->registration,
                    'submitted_at' => $f->submitted_at ? $f->submitted_at->format('d M Y H:i') : null,
                ];
            })->values();

            return response()->json([
                'flights' => $flightItems,
                'selected' => $selected,
                'request_key' => $requestKey,
                'components' => ['airframe', 'engines', 'gear', 'avionics', 'cabin', 'other'],
                'phases' => ['taxi', 'takeoff', 'cruise', 'landing', 'parking'],
                'priorities' => ['low', 'normal', 'high'],
                'csrf_token' => function_exists('csrf_token') && app()->bound('session') ? csrf_token() : null,
            ]);
        }

        return view('opensimoperations::maintenance.defect_create', compact('flights', 'selected', 'requestKey'));
    }

    public function store(Request $request, DefectService $service)
    {
        $values = $request->validate([
            'request_key' => 'required|uuid',
            'pirep_id' => 'required|string|max:100',
            'component' => 'required|in:airframe,engines,gear,avionics,cabin,other',
            'phase' => 'required|in:taxi,takeoff,cruise,landing,parking',
            'priority' => 'required|in:low,normal,high',
            'title' => 'required|string|min:5|max:120',
            'description' => 'required|string|min:20|max:3000',
        ]);
        $id = $service->submit($request->user()->id, $values);

        if ($request->wantsJson() || $request->boolean('preview_data')) {
            return response()->json([
                'success' => true,
                'message' => 'Issue submitted for staff review. Aircraft availability is unchanged.',
                'defect_id' => $id,
            ]);
        }

        return redirect()->route('opensimoperations.defects.show', [$id])->with('success', 'Issue submitted for staff review. Aircraft availability is unchanged.');
    }

    public function show(Request $request, int $id, DefectService $service)
    {
        $service->ensure();
        $query = DB::table('jetsgo_defect_reports')->where('id', $id);
        if (!$request->user()->hasRole('admin')) {
            $query->where('user_id', $request->user()->id);
        }
        $report = $query->first();
        abort_unless($report, 404);
        $history = DB::table('jetsgo_defect_history')->where('defect_id', $id)->orderBy('id')->get();
        $job = $report->work_order_id ? DB::table('jetsgo_maintenance_jobs')->where('id', $report->work_order_id)->first() : null;

        if ($request->wantsJson() || $request->boolean('preview_data')) {
            return response()->json([
                'report' => $report,
                'history' => $history,
                'job' => $job,
            ]);
        }

        return view('opensimoperations::maintenance.defect_show', compact('report', 'history', 'job'));
    }
}
