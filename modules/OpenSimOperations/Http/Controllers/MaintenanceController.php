<?php
namespace Modules\OpenSimOperations\Http\Controllers;
use App\Contracts\Controller;
use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Enums\AircraftState;
use App\Models\Enums\AircraftStatus;
use Illuminate\Http\Request;
use Modules\OpenSimOperations\Services\MaintenanceService;
use Modules\OpenSimOperations\Services\DefectService;
use Modules\OpenSimOperations\Services\MaintenanceBaseService;
use Illuminate\Support\Facades\DB;

class MaintenanceController extends Controller
{
    private function fleet($user)
    {
        return Aircraft::with(['subfleet.airline', 'airport'])->when(setting('pilots.restrict_to_company'), function ($q) use ($user) {
            $q->whereHas('subfleet', function ($sf) use ($user) { $sf->where('airline_id', $user->airline_id); });
        });
    }
    public function index(Request $request, MaintenanceService $service)
    {
        $request->validate(['q' => 'nullable|string|max:80']); $service->ensure(); $query = $this->fleet($request->user());
        if ($request->filled('q')) { $term = '%'.$request->input('q').'%'; $query->where(function ($q) use ($term) { $q->where('registration','like',$term)->orWhere('icao','like',$term)->orWhere('airport_id','like',$term); }); }
        $aircrafts = $query->orderBy('registration')->paginate(12)->withQueryString(); $profiles = [];
        foreach ($aircrafts as $ac) { $profiles[$ac->id] = $service->profile($ac); }
        return view('opensimoperations::maintenance.index', compact('aircrafts','profiles'));
    }
    public function show(Request $request, string $registration, MaintenanceService $service, DefectService $defectService, MaintenanceBaseService $baseService)
    {
        $service->ensure(); $defectService->ensure(); $aircraft = $this->fleet($request->user())->where('registration',$registration)->firstOrFail();
        $profile = $service->profile($aircraft); $positioning=[];
        $needsService=$service->requiredService($profile,$defectService->approvedRepair($aircraft->id));
        if($needsService){$positioning=$baseService->suitableBases($aircraft,$needsService['kind']);}
        $settings = $service->settings($aircraft->subfleet_id); $admin = $request->user()->hasRole('admin');
        $canSchedule = $admin && $aircraft->state == AircraftState::PARKED && $aircraft->status === AircraftStatus::ACTIVE && !$profile['active'] && !Bid::where('aircraft_id',$aircraft->id)->exists();
        $defects = DB::table('jetsgo_defect_reports')->where('aircraft_id',$aircraft->id)->when(!$admin,function ($q) use ($request) { $q->where('user_id',$request->user()->id); })->orderByDesc('id')->take(20)->get();

        if ($request->wantsJson() || $request->boolean('preview_data')) {
            return response()->json([
                'aircraft' => [
                    'id' => $aircraft->id,
                    'registration' => $aircraft->registration,
                    'name' => $aircraft->name,
                    'icao' => $aircraft->icao,
                    'airport_id' => $aircraft->airport_id,
                    'airport_name' => optional($aircraft->airport)->name,
                    'status' => $aircraft->status,
                    'state' => $aircraft->state,
                    'flight_time' => $aircraft->flight_time,
                    'subfleet' => optional($aircraft->subfleet)->name,
                    'airline' => optional(optional($aircraft->subfleet)->airline)->name,
                ],
                'profile' => $profile,
                'settings' => $settings,
                'admin' => $admin,
                'can_schedule' => $canSchedule,
                'needs_service' => $needsService,
                'positioning' => $positioning,
                'defects' => $defects,
            ]);
        }

        return view('opensimoperations::maintenance.show', compact('aircraft','profile','settings','admin','canSchedule','defects','positioning','needsService'));
    }
    public function schedule(Request $request, string $registration, MaintenanceService $service)
    {
        $request->validate(['kind' => 'required|in:inspection,airframe,engines,gear', 'notes' => 'nullable|string|max:1000']);
        $aircraft = $this->fleet($request->user())->where('registration',$registration)->firstOrFail();
        $service->start($aircraft->id,$request->user()->id,$request->input('kind'),$request->input('notes'));
        return back()->with('success','Work order started and charged to the aircraft airline. Aircraft placed in maintenance.');
    }
    public function complete(Request $request, string $registration, MaintenanceService $service)
    {
        $request->validate(['notes' => 'required|string|min:5|max:1000']); $service->ensure();
        $aircraft = $this->fleet($request->user())->where('registration',$registration)->firstOrFail();
        $service->resolve($aircraft->id,$request->user()->id,false,$request->input('notes'));
        return back()->with('success','Work order signed off. Aircraft released to service.');
    }
    public function cancel(Request $request, string $registration, MaintenanceService $service)
    {
        $request->validate(['notes' => 'required|string|min:5|max:1000']); $service->ensure();
        $aircraft = $this->fleet($request->user())->where('registration',$registration)->firstOrFail();
        $service->resolve($aircraft->id,$request->user()->id,true,$request->input('notes'));
        return back()->with('success','Work order cancelled and payment refunded to the original airline journal.');
    }
}
