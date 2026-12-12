<?php
namespace Modules\OpenSimOperations\Http\Controllers;

use App\Models\Aircraft;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Modules\OpenSimOperations\Services\{MaintenanceService,DefectService,PilotPointsService,PointsRecoveryService,JobHealthService};

class BoardController
{
    public function index(Request $request, DefectService $service)
    {
        $id=$request->user()->id;
        $points=DB::table('jetsgo_pilot_points')->where('user_id',$id)->whereNull('revoked_at');
        return view('opensimoperations::index',[
            'balance'=>$points->sum('points'),'ledger'=>$points->orderByDesc('id')->paginate(20),
            'flights'=>$service->pilotFlights($id)->latest('submitted_at')->limit(50)->get(),
            'reports'=>DB::table('jetsgo_defect_reports')->where('user_id',$id)->latest()->limit(30)->get(),
        ]);
    }

    public function submit(Request $request, DefectService $service)
    {
        $data=$request->validate(['request_key'=>'required|uuid','pirep_id'=>'required|string|max:100',
            'component'=>'required|in:airframe,engines,gear,avionics,other','phase'=>'required|in:ground,departure,cruise,arrival',
            'priority'=>'required|in:normal,high','title'=>'required|string|max:160','description'=>'required|string|max:3000']);
        $service->submit($request->user()->id,$data);
        return back()->with('status','Issue recorded.');
    }

    public function admin(MaintenanceService $service,PilotPointsService $points)
    {
        return view('opensimoperations::admin',[
            'fleet'=>Aircraft::orderBy('registration')->get(['id','registration']),
            'kinds'=>$service->settings()['jobs'],'rates'=>$points->rates(),
            'auto'=>DB::table('jetsgo_maintenance_automation')->find(1),
            'jobs'=>DB::table('jetsgo_maintenance_jobs')->orderByRaw("CASE WHEN status='in_progress' THEN 0 ELSE 1 END")->orderByDesc('id')->paginate(20),
            'defects'=>DB::table('jetsgo_defect_reports')->whereNotIn('status',['resolved','dismissed'])->latest()->paginate(20,['*'],'issues'),
            'pending'=>app(PointsRecoveryService::class)->exceptions(),
            'health'=>app(JobHealthService::class)->statuses(),
        ]);
    }

    public function start(Request $request, MaintenanceService $service)
    {
        $v=$request->validate(['aircraft'=>'required|integer','kind'=>['required',Rule::in(array_keys($service->settings()['jobs']))],
            'notes'=>'nullable|string|max:1000','confirm'=>'accepted']);
        $service->start($v['aircraft'],$request->user()->id,$v['kind'],$v['notes']??null);
        return back()->with('status','Work order opened.');
    }

    public function resolve(Request $request, MaintenanceService $service)
    {
        $v=$request->validate(['job'=>'required|integer','action'=>'required|in:complete,cancel','notes'=>'required|string|max:1000']);
        $job=DB::table('jetsgo_maintenance_jobs')->find($v['job']);
        abort_unless($job,404);
        $service->resolve($job->aircraft_id,$request->user()->id,$v['action']==='cancel',$v['notes'],$job->id);
        return back()->with('status','Work order closed.');
    }

    public function policy(Request $request)
    {
        $enabled=$request->boolean('auto_start');
        DB::table('jetsgo_maintenance_automation')->where('id',1)->update([
            'auto_start'=>$enabled,'authorized_by'=>$enabled?$request->user()->id:null,'updated_at'=>now(),
        ]);
        return back()->with('status','Maintenance automation updated.');
    }

    public function review(Request $request, DefectService $service)
    {
        $v=$request->validate(['issue'=>'required|integer','version'=>'required|integer',
            'status'=>'required|in:reviewing,resolved,dismissed,approve','findings'=>'required|string|max:2000',
            'repair_kind'=>'required_if:status,approve|in:inspection,airframe,engines,gear']);
        if ($v['status']==='approve') $service->approveRepair($v['issue'],$request->user()->id,$v+['auto_resolve'=>true]);
        else $service->review($v['issue'],$request->user()->id,$v);
        return back()->with('status','Issue reviewed.');
    }

    public function retry(Request $request, PointsRecoveryService $service)
    {
        $pilot=$request->validate(['pilot'=>'required|integer|exists:users,id'])['pilot'];
        $service->markDirty($pilot);
        return back()->with('status',$service->process($pilot)?'Points reconciled.':'Still pending. See the retry queue.');
    }

    public function rates(Request $request,PilotPointsService $service)
    {
        $rules=[];
        foreach (PilotPointsService::DEFAULTS as $key=>$value) $rules['rates.'.$key]='required|integer|min:0|max:100000';
        $data=$request->validate($rules);
        DB::transaction(fn()=>$service->saveRates($data['rates']));
        return back()->with('status','Rates saved. New rates apply when points are recalculated.');
    }
}
