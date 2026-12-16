<?php
namespace Modules\OpenSimOperations\Http\Controllers\Admin;
use App\Contracts\Controller;
use App\Models\Aircraft;
use App\Models\Airline;
use App\Models\Subfleet;
use App\Models\Enums\AircraftState;
use App\Models\Enums\AircraftStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\OpenSimOperations\Models\MaintenanceJob;
use Modules\OpenSimOperations\Services\MaintenanceService;
use Modules\OpenSimOperations\Services\DefectService;

class MaintenanceAdminController extends Controller
{
    public function index(Request $request, MaintenanceService $service)
    {
        $request->validate(['subfleet_id'=>'nullable|integer|exists:subfleets,id','queue'=>'nullable|in:all,blocked,attention,error,ready_for_release,in_service']);
        $service->ensure(); $selectedSubfleet = $request->input('subfleet_id'); $settings = $service->settings($selectedSubfleet);
        $subfleets = Subfleet::with('airline')->orderBy('type')->get();
        $overrides = DB::table('jetsgo_maintenance_subfleet_programs')->pluck('subfleet_id')->all();
        $jobs = DB::table('jetsgo_maintenance_jobs as j')->leftJoin('aircraft as a','a.id','=','j.aircraft_id')->leftJoin('airlines as l','l.id','=','j.airline_id')
            ->select('j.*','a.registration','l.icao as airline_code')->orderByDesc('j.id')->paginate(20);
        $aircrafts = Aircraft::with('subfleet.airline')->where('state',AircraftState::PARKED)->where('status',AircraftStatus::ACTIVE)->orderBy('registration')->get();
        $airlines = Airline::with('journal')->orderBy('icao')->get(); $funds = [];
        foreach ($airlines as $airline) { $funds[$airline->id] = $airline->journal ? $service->availableFunds($airline->journal) : null; }
        $readiness = [];
        foreach ($aircrafts as $ac) {
            $airline = optional($ac->subfleet)->airline; $journal = $airline ? $airline->journal : null;
            $reason = !$journal ? 'Airline finance journal is missing.' : ($journal->currency !== setting('units.currency','USD') ? 'Airline journal currency does not match finance settings.' : '');
            if (\App\Models\Bid::where('aircraft_id',$ac->id)->exists()) { $reason = 'Aircraft has a booking. Remove the booking before maintenance.'; }
            elseif ($ac->simbriefs()->whereNull('pirep_id')->exists()) { $reason = 'Aircraft has an unfiled SimBrief plan. Resolve it before maintenance.'; }
            $readiness[$ac->id] = ['reason'=>$reason,'funds'=>$journal ? (float)$funds[$airline->id]->getValue() : 0];
        }
        app(\Modules\OpenSimOperations\Services\AirlineFundingService::class)->ensure();
        $capitalEntries=DB::table('jetsgo_airline_capital as c')->leftJoin('airlines as l','l.id','=','c.airline_id')->select('c.*','l.icao as airline_code')->orderByDesc('c.id')->take(10)->get();
        $policyService=app(\Modules\OpenSimOperations\Services\MaintenancePolicyService::class); $policyService->ensure(); $policy=$policyService->settings();
        $operations=app(\Modules\OpenSimOperations\Services\MaintenanceOperationsService::class)->report($airlines,$service,$policy);
        $automation = DB::table('jetsgo_maintenance_automation')->where('id',1)->first();
        $queueFilter=$request->input('queue','all');
        $checksQuery=DB::table('jetsgo_maintenance_checks as c')->leftJoin('aircraft as a','a.id','=','c.aircraft_id')->select('c.*','a.registration');
        if ($queueFilter!=='all') { $checksQuery->where('c.result',$queueFilter); }
        $checks=$checksQuery->orderByRaw("CASE WHEN c.result = 'blocked' THEN 0 WHEN c.result = 'error' THEN 1 WHEN c.result = 'ready_for_release' THEN 2 WHEN c.result = 'attention' THEN 3 ELSE 4 END")->orderBy('c.next_retry_at')->orderBy('a.registration')->paginate(15,['*'],'check_page')->withQueryString();
        $queueCounts=DB::table('jetsgo_maintenance_checks')->selectRaw('result, COUNT(*) as total')->groupBy('result')->pluck('total','result');
        $cronLast=app(\App\Repositories\KvpRepository::class)->get('cron_last_run');
        $cronHealthy=false; $cronCommand=null;
        try { $cronHealthy=$automation->last_tick_at && \Carbon\Carbon::parse($automation->last_tick_at)->greaterThan(now()->subMinutes(3)); } catch (\Throwable $ignored) {}
        try { $cronCommand=app(\App\Services\CronService::class)->getCronExecString(); $cronCommand=str_replace(['artisan schedule:run','bin/cron'],['artisan opensim:maintenance-sweep','artisan opensim:maintenance-sweep'],$cronCommand); } catch (\Throwable $ignored) {}
        $programs = [];
        foreach ($subfleets as $sf) { $programs[$sf->id] = $service->settings($sf->id); }
        return view('opensimoperations::admin.maintenance',compact('jobs','aircrafts','airlines','settings','subfleets','selectedSubfleet','overrides','programs','funds','readiness','automation','checks','queueFilter','queueCounts','cronLast','cronHealthy','cronCommand','capitalEntries','policy','operations'));
    }
    public function fund(Request $request, \Modules\OpenSimOperations\Services\AirlineFundingService $service)
    {
        $values=$request->validate(['airline_id'=>'required|integer|exists:airlines,id',
            'amount'=>['required','numeric','min:1','max:100000000','regex:/^\d{1,9}(\.\d{1,2})?$/'],
            'reason'=>'required|string|min:10|max:1000','request_key'=>'required|uuid']);
        $funding=$service->fund((int)$values['airline_id'],$request->user()->id,(string)$values['amount'],$values['reason'],$values['request_key']);
        return back()->with('success','Virtual capital #'.$funding->id.' recorded: '.number_format($funding->amount,2).' '.$funding->currency.'. Existing ledger entries were preserved.');
    }
    public function automation(Request $request, MaintenanceService $service)
    {
        $values=$request->validate(['auto_start'=>'required|boolean','cash_reserve'=>'required|numeric|min:0|max:100000000','max_concurrent'=>'required|integer|min:1|max:100','subfleet_percent'=>'required|integer|min:1|max:100','work_order_billing'=>'required|boolean']); $service->ensure();
        $policyService=app(\Modules\OpenSimOperations\Services\MaintenancePolicyService::class); $policyService->ensure();
        DB::table('jetsgo_maintenance_policy')->where('id',1)->update(['configuration'=>json_encode(['cash_reserve'=>(float)$values['cash_reserve'],'max_concurrent'=>(int)$values['max_concurrent'],'subfleet_percent'=>(int)$values['subfleet_percent'],'work_order_billing'=>(bool)$values['work_order_billing']]),'updated_by'=>$request->user()->id,'updated_at'=>now()]);
        DB::table('jetsgo_maintenance_automation')->where('id',1)->update(['auto_start'=>(bool)$values['auto_start'],'authorized_by'=>$request->user()->id,'updated_at'=>now()]);
        return back()->with('success','Automation settings saved. Accepted PIREPs and hourly cron will check aircraft.');
    }
    public function checkNow(Request $request)
    {
        $request->validate(['aircraft_id'=>'required|integer|exists:aircraft,id']);
        app(\Modules\OpenSimOperations\Services\MaintenanceAutomation::class)->check($request->input('aircraft_id'),'admin-check');
        return back()->with('success','Aircraft checked. See the automation activity below for its result.');
    }
    public function save(Request $request, MaintenanceService $service)
    {
        $rules = ['subfleet_id'=>'nullable|integer|exists:subfleets,id','wear.firm_landing_rate' => 'required|integer|min:300|max:2000'];
        foreach (['airframe','engines','gear'] as $key) {
            $rules['intervals.'.$key.'.hours'] = 'required|integer|min:10|max:100000';
            $rules['intervals.'.$key.'.cycles'] = 'required|integer|min:10|max:100000';
            $rules['intervals.'.$key.'.days'] = 'required|integer|min:1|max:3650';
        }
        foreach (['inspection','airframe','engines','gear'] as $key) {
            $rules['jobs.'.$key.'.minutes'] = 'required|integer|min:1|max:43200';
            $rules['jobs.'.$key.'.cost'] = 'required|numeric|min:1|max:1000000';
        }
        $values = $request->validate($rules); $service->ensure();
        $configuration = $service->defaults();
        $configuration['wear']['firm_landing_rate'] = (int)$values['wear']['firm_landing_rate'];
        foreach (['airframe','engines','gear'] as $key) { foreach (['hours','cycles','days'] as $unit) { $configuration['intervals'][$key][$unit] = (int)$values['intervals'][$key][$unit]; } }
        foreach (['inspection','airframe','engines','gear'] as $key) { $configuration['jobs'][$key]['minutes'] = (int)$values['jobs'][$key]['minutes']; $configuration['jobs'][$key]['cost'] = round((float)$values['jobs'][$key]['cost'],2); }
        $subfleetId = $request->input('subfleet_id');
        $table = $subfleetId ? 'jetsgo_maintenance_subfleet_programs' : 'jetsgo_maintenance_programs';
        $key = $subfleetId ? ['subfleet_id'=>(int)$subfleetId] : ['id'=>1];
        DB::table($table)->insertOrIgnore($key + ['configuration'=>json_encode($configuration),'updated_by'=>$request->user()->id,'created_at'=>now(),'updated_at'=>now()]);
        DB::table($table)->where($key)->update(['configuration'=>json_encode($configuration),'updated_by'=>$request->user()->id,'updated_at'=>now()]);
        return back()->with('success','Maintenance program saved to the database. Existing work-order prices and durations are unchanged.');
    }
    public function start(Request $request, MaintenanceService $service)
    {
        $request->validate(['aircraft_id'=>'required|integer|exists:aircraft,id','kind'=>'required|in:inspection,airframe,engines,gear','notes'=>'nullable|string|max:1000']);
        $service->start($request->input('aircraft_id'),$request->user()->id,$request->input('kind'),$request->input('notes'));
        return back()->with('success','Airline payment recorded. Aircraft placed in maintenance.');
    }
    public function resolve(Request $request, int $id, MaintenanceService $service)
    {
        $request->validate(['action'=>'required|in:complete,cancel','notes'=>'required|string|min:5|max:1000']); $service->ensure();
        $job = MaintenanceJob::findOrFail($id);
        $service->resolve($job->aircraft_id,$request->user()->id,$request->input('action')==='cancel',$request->input('notes'),$job->id);
        return back()->with('success','Work order resolved and aircraft status updated. Cancellation refunds are recorded in the original airline journal.');
    }

    public function reset(Request $request, int $subfleet, MaintenanceService $service)
    {
        $service->ensure(); Subfleet::findOrFail($subfleet);
        DB::table('jetsgo_maintenance_subfleet_programs')->where('subfleet_id',$subfleet)->delete();
        return back()->with('success','Subfleet now inherits the airline-wide maintenance defaults.');
    }

    public function planning(Request $request, MaintenanceService $service, DefectService $defectService)
    {
        $request->validate(['subfleet_id'=>'nullable|integer|exists:subfleets,id','q'=>'nullable|string|max:80',
            'focus'=>'nullable|in:all,intervention,overdue,inspection,defects,release,servicing,data,approaching',
            'sort'=>'nullable|in:priority,registration,margin']);
        $service->ensure(); $defectService->ensure(); $query = Aircraft::with(['subfleet.airline','airport']);
        if ($request->filled('subfleet_id')) { $query->where('subfleet_id',$request->input('subfleet_id')); }
        if ($request->filled('q')) { $query->where('registration','like','%'.$request->input('q').'%'); }
        // Calculate priority across every matching aircraft before paginating.
        $candidates = $query->orderBy('registration')->get(); $candidateIds = $candidates->pluck('id');
        $profiles = []; $priorities = []; $focus = $request->input('focus','all'); $sort = $request->input('sort','priority');
        $defectStats = DB::table('jetsgo_defect_reports')->whereIn('aircraft_id',$candidateIds)->whereIn('status',['reported','reviewing','deferred'])
            ->selectRaw('aircraft_id, COUNT(*) as total, SUM(CASE WHEN priority = ? THEN 1 ELSE 0 END) as requested_high_count, SUM(CASE WHEN status = ? AND deferred_until < ? THEN 1 ELSE 0 END) as overdue_review',['high','deferred',now()])
            ->groupBy('aircraft_id')->get()->keyBy('aircraft_id');
        $defectCounts = $defectStats->map(function ($row) { return (int)$row->total; });
        foreach ($candidates as $ac) {
            $profile = $service->profile($ac); $profiles[$ac->id] = $profile;
            $stats = $defectStats->get($ac->id); $open = $stats ? (int)$stats->total : 0;
            $high = $stats && $stats->requested_high_count > 0; $reviewOverdue = $stats && $stats->overdue_review > 0;
            $release = $profile['active'] && $profile['active']->status === 'in_progress' && \Carbon\Carbon::parse($profile['active']->ends_at)->isPast();
            $servicing = (bool)$profile['active'];
            $due = !$servicing && collect($profile['components'])->contains(function ($c) { return $c['due']; });
            $inspection = $profile['inspection_required'];
            $data = $profile['score'] === null || collect($profile['components'])->contains(function ($c) { return $c['missing_hour_reports'] > 0; });
            $approaching = !$servicing && !$due && $profile['score'] !== null && $profile['score'] <= 20;
            $rank = 7; $label = 'Within service intervals'; $reasons = [];
            if ($servicing) { $rank=6; $label='Service in progress'; }
            if ($data && !$servicing) { $rank=5; $label='Data review'; }
            if ($approaching) { $rank=4; $label='Service approaching'; }
            if ($open) { $rank=3; $label='Pilot report review'; $reasons[]=$open.' open pilot reports'; }
            if ($due) { $rank=2; $label='Service overdue'; $reasons[]='At least one service interval has been reached'; }
            if ($release) { $rank=1; $label='Automatic release pending'; $reasons[]='Service duration elapsed; automatic release is pending the next cron run'; }
            if ($inspection || $reviewOverdue || $high) { $rank=0; $label='Priority review'; }
            if ($inspection) { $reasons[]='Recorded landing inspection flag'; }
            if ($reviewOverdue) { $reasons[]='Deferred report review is overdue'; }
            if ($high) { $reasons[]='Pilot requested high-priority review'; }
            $priorities[$ac->id] = compact('rank','label','reasons','release','servicing','due','inspection','data','approaching','open') + ['intervention'=>$rank<=3];
        }
        $interventionCount = $candidates->filter(function ($ac) use ($priorities) { return $priorities[$ac->id]['intervention']; })->count();
        $matching = $candidates->filter(function ($ac) use ($priorities,$focus) {
            $p=$priorities[$ac->id];
            if ($focus === 'all') { return true; }
            if ($focus === 'overdue') { return $p['due']; }
            if ($focus === 'defects') { return $p['open'] > 0; }
            return $p[$focus];
        });
        $matching = $matching->sort(function ($a,$b) use ($priorities,$profiles,$sort) {
            if ($sort === 'registration') { return strnatcasecmp((string)$a->registration,(string)$b->registration); }
            $av = $sort === 'margin' ? ($profiles[$a->id]['score'] ?? 101) : $priorities[$a->id]['rank'];
            $bv = $sort === 'margin' ? ($profiles[$b->id]['score'] ?? 101) : $priorities[$b->id]['rank'];
            return ($av <=> $bv) ?: strnatcasecmp((string)$a->registration,(string)$b->registration);
        })->values();
        $page = max(1,(int)$request->input('page',1));
        $aircrafts = new \Illuminate\Pagination\LengthAwarePaginator($matching->slice(($page-1)*20,20)->values(),$matching->count(),20,$page,['path'=>$request->url(),'query'=>$request->except('page')]);
        $ids=$aircrafts->pluck('id');
        $bookings = \App\Models\Bid::with('flight')->whereIn('aircraft_id',$ids)->get()->groupBy('aircraft_id');
        $rotations = \Illuminate\Support\Facades\Schema::hasTable('jetsgo_rotations') ? DB::table('jetsgo_rotations')->whereIn('aircraft_id',$ids)->get()->groupBy('aircraft_id') : collect();
        $rotationFlights=collect();
        foreach ($rotations as $group) { foreach ($group as $rotation) { $rotationFlights=$rotationFlights->merge(json_decode($rotation->legs,true) ?: []); } }
        $flights=\App\Models\Flight::whereIn('id',$rotationFlights->unique())->get()->keyBy('id');
        $events=collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('event_challenges')) {
            $events=DB::table('event_challenges')->where('status','active')->where('end_date','>=',now())->where('start_date','<=',now()->addDays(30))->orderBy('start_date')->take(10)->get();
        }
        $subfleets=Subfleet::with('airline')->orderBy('type')->get();
        return view('opensimoperations::admin.maintenance_planning',compact('aircrafts','profiles','bookings','rotations','flights','events','subfleets','defectCounts','priorities','focus','sort','interventionCount'));
    }
}
