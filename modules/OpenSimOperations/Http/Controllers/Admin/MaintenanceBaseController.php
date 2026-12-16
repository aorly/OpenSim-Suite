<?php
namespace Modules\OpenSimOperations\Http\Controllers\Admin;
use App\Contracts\Controller;
use App\Models\Aircraft;
use App\Models\Subfleet;
use App\Models\Bid;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\OpenSimOperations\Models\MaintenanceJob;
use Modules\OpenSimOperations\Services\MaintenanceService;
use Modules\OpenSimOperations\Services\MaintenanceBaseService;
use Modules\OpenSimOperations\Services\DefectService;
class MaintenanceBaseController extends Controller
{
    public function index(MaintenanceService $maintenance,MaintenanceBaseService $service)
    {
        $maintenance->ensure();
        $bases=DB::table('jetsgo_maintenance_bases')->orderBy('airport_id')->get();
        $occupancy=[]; foreach($bases as $base){$occupancy[$base->id]=$service->occupancy($base->id);}
        $enabled=(bool)DB::table('jetsgo_maintenance_base_policy')->where('id',1)->value('enabled');
        $subfleets=Subfleet::orderBy('name')->get(); $aircraft=Aircraft::orderBy('registration')->get();
        $activeBases=$bases->where('active',true);
        $approvedSubfleetIds=$activeBases->flatMap(function($base){return json_decode($base->subfleet_ids,true) ?: [];})
            ->map(function($id){return (int)$id;})->unique();
        $uncoveredSubfleets=$subfleets->reject(function($subfleet)use($approvedSubfleetIds){return $approvedSubfleetIds->contains((int)$subfleet->id);})->values();
        $metrics=[
            'total_bases'=>$bases->count(),
            'active_bases'=>$activeBases->count(),
            'open_slots'=>$activeBases->sum(function($base)use($occupancy){return max(0,(int)$base->slots-(int)($occupancy[$base->id] ?? 0));}),
            'approved_subfleets'=>$approvedSubfleetIds->count(),
            'fleet_subfleets'=>$subfleets->count(),
        ];
        return view('opensimoperations::admin.maintenance_bases',compact('bases','occupancy','enabled','subfleets','aircraft','metrics','uncoveredSubfleets'));
    }
    public function readiness(MaintenanceService $maintenance,MaintenanceBaseService $service,DefectService $defects)
    {
        $maintenance->ensure(); $service->ensure(); $defects->ensure();
        $enabled=(bool)DB::table('jetsgo_maintenance_base_policy')->where('id',1)->value('enabled');
        $aircraft=Aircraft::with(['subfleet','airport'])->orderBy('registration')->get();
        $snapshots=DB::table('jetsgo_maintenance_aircraft')->whereIn('aircraft_id',$aircraft->pluck('id'))->get()->keyBy('aircraft_id');
        $rows=[];
        foreach($aircraft as $plane){
            $snapshot=$snapshots->get($plane->id); $profile=$snapshot ? (json_decode($snapshot->snapshot,true) ?: []) : [];
            $required=$maintenance->requiredService($profile,$defects->approvedRepair($plane->id));
            if(!$required){$rows[]=['aircraft'=>$plane,'need'=>$snapshot ? 'No current service need' : 'Service data not calculated yet','base'=>'—','slots'=>'—','route'=>'—','status'=>$snapshot ? 'No current service need' : 'Waiting for maintenance scan','free_url'=>null,'position_url'=>null,'start_url'=>null,'priority'=>$snapshot ? 20 : 21];continue;}
            $kind=$required['kind'];
            $bases=$service->suitableBases($plane,$kind); $stationBase=collect($bases)->first(function($b)use($plane){return $b['airport']->id===$plane->airport_id;});
            $availableTargets=collect($bases)->filter(function($b)use($plane){return !$b['full'] && $b['airport']->id!==$plane->airport_id;});
            if($stationBase && !$stationBase['full'])$availableTargets=collect();
            $target=$availableTargets->first();
            $route=null; $freeUrl=null;
            foreach($availableTargets as $candidate){
                $scheduled=$service->scheduledRoute($plane->airport_id,$candidate['airport']->id,(int)$plane->subfleet_id);
                if($scheduled){$target=$candidate;$route=$scheduled;break;}
            }
            if($target && !$route && \Illuminate\Support\Facades\Route::has('freeroute.index'))$freeUrl=route('freeroute.index',['dep_icao'=>$plane->airport_id,'arr_icao'=>$target['airport']->id,'aircraft_id'=>$plane->id]);
            $blocker=null;
            if($plane->status!==\App\Models\Enums\AircraftStatus::ACTIVE){
                $label=\App\Models\Enums\AircraftStatus::$labels[$plane->status] ?? $plane->status;
                $blocker='Aircraft status: '.__(str_starts_with((string)$label,'aircraft.') ? $label : (string)$label);
            } elseif($plane->state!==\App\Models\Enums\AircraftState::PARKED){
                $label=\App\Models\Enums\AircraftState::$labels[$plane->state] ?? 'unknown';
                $blocker='Aircraft state: '.$label.' (must be parked)';
            } elseif(Bid::where('aircraft_id',$plane->id)->exists()){
                $blocker='An aircraft booking must be cleared first';
            } elseif($plane->simbriefs()->whereNull('pirep_id')->exists()){
                $blocker='An unfiled SimBrief plan must be resolved first';
            } elseif(MaintenanceJob::where('aircraft_id',$plane->id)->whereNull('cancelled_at')->where(function($q){$q->where('status','in_progress')->orWhere(function($q){$q->where('status','legacy')->where('ends_at','>',now());});})->exists()){
                $blocker='An active work order already exists';
            }
            if(!$bases){$state='No compatible maintenance base';}
            elseif($blocker){$state='Blocked · '.$blocker;}
            elseif($stationBase && !$stationBase['full']){$state='Ready at a compatible base';}
            elseif($stationBase && $stationBase['full']){$state='At base · hangar full';}
            elseif($target && $route){$state='Positioning available · scheduled flight';}
            elseif($target && $freeUrl){$state='Positioning available · free route';}
            elseif($target){$state='Positioning needs an eligible route';}
            elseif($bases){$state='Compatible bases full · waiting for slot';}
            else{$state='No compatible maintenance base';}
            $priority=match(true){
                str_contains($state,'No compatible maintenance base')=>1,
                str_contains($state,'full')=>2,
                str_contains($state,'Blocked')=>3,
                str_contains($state,'needs an eligible route')=>3,
                str_contains($state,'Positioning available')=>4,
                str_contains($state,'Ready at a compatible base')=>5,
                default=>6,
            };
            $positionUrl=!$blocker ? ($route ? route('frontend.flights.show',[$route->id,'maintenance_aircraft'=>$plane->id]) : ($freeUrl ?: null)) : null;
            $startUrl=$stationBase && !$stationBase['full'] && !$blocker
                ? route('opensimoperations.admin.maintenance',['aircraft_id'=>$plane->id,'subfleet_id'=>$plane->subfleet_id,'kind'=>$kind])
                : null;
            $rows[]=['aircraft'=>$plane,'need'=>$required['label'],'base'=>$target ? $target['airport']->id : ($stationBase ? $stationBase['airport']->id : 'No compatible base'),
                'slots'=>$target ? $target['remaining'].' open of '.$target['base']->slots : ($stationBase ? $stationBase['remaining'].' open of '.$stationBase['base']->slots : '—'),
                'route'=>$stationBase && !$stationBase['full'] ? 'Already at base' : ($route ? $route->ident : ($freeUrl ? 'Free route available' : 'No route found')),'status'=>$state,'free_url'=>$freeUrl,'position_url'=>$positionUrl,'start_url'=>$startUrl,'priority'=>$priority];
        }
        $rows=collect($rows)->sortBy(function($row){return [$row['priority'],$row['aircraft']->registration];})->values()->all();
        $counts=collect($rows)->countBy('status');
        $needsIntervention=collect($rows)->where('priority','<=',3)->count();
        return view('opensimoperations::admin.maintenance_readiness',compact('rows','counts','enabled','needsIntervention'));
    }
    public function prefill(Request $request,MaintenanceService $maintenance)
    {
        $maintenance->ensure();
        $result=DB::transaction(function()use($request){
            DB::table('jetsgo_maintenance_base_policy')->where('id',1)->lockForUpdate()->first();
            $hubs=\App\Models\Airport::where('hub',true)->orderBy('id')->get();
            $created=0; $skipped=0;
            foreach($hubs as $hub){
                // Approvals derive from actual home-base assignments, never aircraft type guesses.
                $based=Aircraft::where('hub_id',$hub->id)->whereNotNull('subfleet_id')->get(['id','subfleet_id']);
                $subfleetIds=$based->pluck('subfleet_id')->map(function($id){return (int)$id;})->unique()->values()->all();
                if(!$subfleetIds){$skipped++;continue;}
                $created+=DB::table('jetsgo_maintenance_bases')->insertOrIgnore([
                    'airport_id'=>$hub->id,'slots'=>max(1,min(3,(int)ceil($based->count()/20))),
                    'capabilities'=>json_encode(['inspection','airframe','engines','gear']),
                    'subfleet_ids'=>json_encode($subfleetIds),'active'=>true,'updated_by'=>$request->user()->id,
                    'created_at'=>now(),'updated_at'=>now()
                ]);
            }
            return compact('created','skipped');
        });
        return back()->with('success',$result['created'].' maintenance bases added from configured hubs and aircraft home-base assignments. '.$result['skipped'].' hubs skipped without based aircraft. Existing bases and enforcement settings were preserved. Slots and full-service capabilities are editable simulator presets.');
    }
    public function save(Request $request,MaintenanceService $maintenance)
    {
        $v=$request->validate(['airport_id'=>'required|string|max:5|exists:airports,id','slots'=>'required|integer|min:1|max:100',
            'capabilities'=>'required|array|min:1','capabilities.*'=>'required|in:inspection,airframe,engines,gear',
            'subfleet_ids'=>'required|array|min:1','subfleet_ids.*'=>'required|integer|exists:subfleets,id','active'=>'required|boolean']);
        $maintenance->ensure();
        DB::transaction(function()use($v,$request){
            DB::table('jetsgo_maintenance_base_policy')->where('id',1)->lockForUpdate()->first();
            $existing=DB::table('jetsgo_maintenance_bases')->where('airport_id',$v['airport_id'])->lockForUpdate()->first();
            $values=['slots'=>(int)$v['slots'],'capabilities'=>json_encode(array_values(array_unique($v['capabilities']))),
                'subfleet_ids'=>json_encode(array_values(array_unique(array_map('intval',$v['subfleet_ids'])))),'active'=>(bool)$v['active'],'updated_by'=>$request->user()->id,'updated_at'=>now()];
            if($existing){DB::table('jetsgo_maintenance_bases')->where('id',$existing->id)->update($values);}
            else{DB::table('jetsgo_maintenance_bases')->insert($values+['airport_id'=>$v['airport_id'],'created_at'=>now()]);}
        });
        return back()->with('success','Base saved. Existing work orders retain their slots and service schedules; new rules apply to new orders.');
    }
    public function policy(Request $request,MaintenanceService $maintenance)
    {
        $v=$request->validate(['enabled'=>'required|boolean']); $maintenance->ensure();
        DB::transaction(function()use($v,$request){
            DB::table('jetsgo_maintenance_base_policy')->where('id',1)->lockForUpdate()->first();
            if($v['enabled'] && !DB::table('jetsgo_maintenance_bases')->where('active',true)->exists()){
                throw \Illuminate\Validation\ValidationException::withMessages(['enabled'=>'Configure an active base before enabling location restrictions.']);
            }
            DB::table('jetsgo_maintenance_base_policy')->where('id',1)->update(['enabled'=>(bool)$v['enabled'],'updated_by'=>$request->user()->id,'updated_at'=>now()]);
        });
        return back()->with('success','Base enforcement updated. The scheduler will retry queued aircraft automatically.');
    }
    public function photo(Request $request)
    {
        $v=$request->validate(['aircraft_id'=>'required|integer|exists:aircraft,id','photo'=>'required|image|mimes:png,jpg,jpeg,webp|max:4096']);
        $aircraft=Aircraft::findOrFail($v['aircraft_id']); $name=strtolower($aircraft->registration);
        abort_unless(preg_match('/^[a-z0-9-]+$/D',$name),422,'Unsupported aircraft registration.');
        $directory=public_path('image/aircraft'); if(!is_dir($directory)){mkdir($directory,0755,true);}
        $file=$request->file('photo'); $file->move($directory,$name.'.'.$file->extension());
        return back()->with('success','Aircraft photograph saved for '.$aircraft->registration.'.');
    }
}
