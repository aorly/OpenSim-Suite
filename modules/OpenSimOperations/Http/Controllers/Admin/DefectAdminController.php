<?php
namespace Modules\OpenSimOperations\Http\Controllers\Admin;
use App\Contracts\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\OpenSimOperations\Services\DefectService;

class DefectAdminController extends Controller
{
    public function index(Request $request, DefectService $service)
    {
        $request->validate(['status'=>'nullable|in:open,all,reported,reviewing,deferred,resolved,dismissed','q'=>'nullable|string|max:80']); $service->ensure();
        $query = DB::table('jetsgo_defect_reports'); $status = $request->input('status','open');
        if ($status === 'open') { $query->whereIn('status',['reported','reviewing','deferred']); }
        elseif ($status !== 'all') { $query->where('status',$status); }
        if ($request->filled('q')) { $term='%'.$request->input('q').'%'; $query->where(function ($q) use ($term) { $q->where('registration','like',$term)->orWhere('title','like',$term); }); }
        $reports = $query->orderByRaw("CASE WHEN status = 'deferred' AND deferred_until < CURRENT_TIMESTAMP THEN 0 WHEN priority = 'high' THEN 1 ELSE 2 END")->orderBy('created_at')->paginate(20)->withQueryString();
        return view('opensimoperations::admin.defects',compact('reports','status'));
    }
    public function show(Request $request, int $id, DefectService $service)
    {
        $service->ensure(); $report = DB::table('jetsgo_defect_reports')->where('id',$id)->first(); abort_unless($report,404);
        $history = DB::table('jetsgo_defect_history')->where('defect_id',$id)->orderBy('id')->get();
        $jobs = DB::table('jetsgo_maintenance_jobs')->where('aircraft_id',$report->aircraft_id)->orderByDesc('id')->take(50)->get();
        if ($report->work_order_id && !$jobs->contains('id',$report->work_order_id)) { $job=DB::table('jetsgo_maintenance_jobs')->where('id',$report->work_order_id)->first(); if ($job) { $jobs->prepend($job); } }
        $aircraft=\App\Models\Aircraft::find($report->aircraft_id);
        $repairJobs=app(\Modules\OpenSimOperations\Services\MaintenanceService::class)->settings($aircraft ? $aircraft->subfleet_id : null)['jobs'];
        $recommended=in_array($report->component,['airframe','engines','gear']) ? $report->component : 'inspection';
        return view('opensimoperations::admin.defect_review',compact('report','history','jobs','repairJobs','recommended'));
    }
    public function repair(Request $request,int $id,DefectService $service)
    {
        $values=$request->validate(['version'=>'required|integer|min:1','repair_kind'=>'required|in:inspection,airframe,engines,gear','auto_resolve'=>'required|boolean','findings'=>'required|string|min:20|max:5000']);
        $service->approveRepair($id,$request->user()->id,$values);
        return back()->with('success','Repair approved and queued. Automatic scheduling will apply capacity and reserve checks.');
    }
    public function update(Request $request, int $id, DefectService $service)
    {
        $values = $request->validate(['version'=>'required|integer|min:1','status'=>'required|in:reported,reviewing,deferred,resolved,dismissed','work_order_id'=>'nullable|integer',
            'findings'=>'required|string|min:20|max:5000','deferred_until'=>'exclude_unless:status,deferred|required|date_format:Y-m-d|after:today|before_or_equal:'.now('UTC')->addDays(90)->format('Y-m-d')]);
        $service->review($id,$request->user()->id,$values);
        return back()->with('success','Review saved with a permanent history entry. Aircraft status and balances are unchanged.');
    }
}
