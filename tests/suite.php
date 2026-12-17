<?php
use Illuminate\Support\Facades\{DB,Schema};
use Modules\OpenSimChallenges\Http\Controllers\BoardController as EventsBoard;
use Modules\OpenSimOperations\Http\Controllers\BoardController as OperationsBoard;
use Modules\OpenSimOperations\Services\{MaintenanceService,PilotPointsService};
use App\Models\Enums\PirepState;

$hub=app(Modules\OpenSimCore\Http\Controllers\SuiteController::class)->pilot()->render();
verify(substr_count($hub,'list-group-item-action')===16,'All enabled pilot tools are reachable through one menu');
$registry=app(Modules\OpenSimCore\Services\CapabilityRegistry::class);
$connections=app(Modules\OpenSimCore\Services\DependencyHealth::class)->integrations($registry);
verify(count($connections)===8 && !array_filter($connections,fn($row)=>$row['missing']), 'All eight optional integrations registered');
$html=view('opensimcore::index',['integrations'=>$connections,'capabilities'=>$registry->available(),'airportCapabilities'=>[],'modules'=>[]])->render();
verify(substr_count($html,'Connected')===8,'Admin connection overview');
verify(str_contains($html,'class="os-head"') && str_contains($html,'class="os-switch"'),'Suite admin navigation');
$listing->setRelation('user',$host)->setRelation('requests',collect());
foreach ([
    view('sharedcockpit::admin.edit',['listing'=>$listing,'pilots'=>collect([$host]),'airports'=>collect()]),
    view('TypeRatingExams::admin.questions',['exam'=>$exam,'questions'=>$exam->questions]),
] as $detail) {
    $output=$detail->render();
    verify(substr_count($output,'class="os-head"')===1 && str_contains($output,'class="os-actions"'),'Shared admin detail layout');
}
$rules=app(Modules\OpenSimAcars\Services\AcarsRuleService::class);
verify($rules->seedMissing()>0 && $rules->seedMissing()===0,'Seed ACARS rules exactly once');
DB::table('jgo_acars_rules')->where('id',1)->update(['enabled'=>true]);
$manifest=$rules->getRuleManifest();
verify(count($manifest['rules'])>0,'Enabled rules delivered');
verify(count($rules->scopeSnapshot())===count($manifest['rules']),'Enabled policies frozen at prefile');
$policyFixture=['test'=>['name'=>'Stable approach','points'=>-7,'severity'=>'penalty','types'=>['A320'],'aircraft_ids'=>[],'cooldown_sec'=>60]];
$airframeFixture=new \App\Models\Aircraft();
$airframeFixture->setRawAttributes(['id'=>44,'icao'=>'A320'],true);
$eventFixture=['rule_id'=>'test','points'=>500,'severity'=>'reject','rule_name'=>'Forged','triggered_at'=>'2026-01-01T10:00:00Z'];
$checkedEvents=$rules->scoredEvents([$eventFixture,$eventFixture,['rule_id'=>'unknown','severity'=>'reject'],null],$policyFixture,$airframeFixture);
verify(count($checkedEvents)===1 && $checkedEvents[0]['points']===-7 && $checkedEvents[0]['severity']==='penalty'
    && $checkedEvents[0]['rule_name']==='Stable approach','Server enforces policy, cooldown and known rule IDs');
verify($rules->scoredEvents([$eventFixture],$policyFixture,null)===[],'Scoped rules require an aircraft');
verify($rules->scoredEvents([$eventFixture],[],$airframeFixture)===[],'An empty prefile snapshot stays empty');
$airframeFixture->setRawAttributes(['id'=>44,'icao'=>'B738'],true);
verify($rules->scoredEvents([$eventFixture],$policyFixture,$airframeFixture)===[],'Other aircraft types cannot trigger a scoped rule');
verify(app(Modules\OpenSimAcars\Services\AcarsAirportGeometryService::class)->getRunways('EGLL')===[],'No fabricated geometry');
echo "PASS ACARS manifest, duplicate seed and optional geometry.\n";

Schema::create('awards',function ($t) {
    $t->increments('id'); $t->string('name'); $t->softDeletes();
});
$board=app(EventsBoard::class);
$challenge=app(Modules\OpenSimChallenges\Services\ChallengeService::class);
$inputs=['title'=>'Flight series','type'=>'tour','route'=>'LFPG EGLL',
    'start_date'=>now('UTC')->subDay()->format('Y-m-d\TH:i'),'end_date'=>now('UTC')->addDay()->format('Y-m-d\TH:i')];
$form=Illuminate\Http\Request::create('/','POST',$inputs);
$form->setUserResolver(fn()=>$pilot);
$board->save($form,app(Modules\OpenSimChallenges\Services\TourLegs::class));
$id=DB::table('event_challenges')->value('id');
$challenge->join($id,1);
$challenge->join($id,1);
verify(DB::table('event_registrations')->count()===1,'Idempotent registration');
DB::table('event_registrations')->update(['registered_at'=>now()->subMinute()]);
DB::table('pireps')->where('id','roster-pirep')->update(['user_id'=>1,'submitted_at'=>now()]);
$challenge->refresh(1);
$challenge->refresh(1);
verify(DB::table('event_registrations')->value('progress_percent')===100 && DB::table('event_leg_progress')->count()===1,'Tour completion');
$points=app(PilotPointsService::class);
$points->syncUser(1);
verify(DB::table('jetsgo_pilot_points')->where('award_key','event-complete:'.$id)->whereNull('revoked_at')->exists(),'Challenge points');
$history=$registry->resolve('points.history')->totalsForPireps(1,['roster-pirep']);
verify($history->get('roster-pirep')>0,'Logbook includes accepted flight points');
DB::table('pireps')->where('id','roster-pirep')->update(['state'=>PirepState::REJECTED]);
$challenge->refresh(1);
verify(DB::table('event_registrations')->value('progress_percent')===0,'Reversed credit');
$points->syncUser(1);
verify(!DB::table('jetsgo_pilot_points')->where('award_key','event-complete:'.$id)->whereNull('revoked_at')->exists(),'Reversed points');
echo "PASS tour registration, progress, points and rejection.\n";
foreach ([$board,app(OperationsBoard::class)] as $controller) {
    foreach (['index','admin'] as $method) {
        $html=$app->call([$controller,$method],['request'=>$request])->render();
        verify(strlen($html)>100,'Stock board content');
    }
}
echo "PASS stock operations and challenge board rendering.\n";

// A different pilot's plan and a mismatched tail must not start a report.
Schema::table('pireps',function($t){$t->string('source_name')->nullable();});
$app->instance('path.storage',sys_get_temp_dir());
$app->useStoragePath(sys_get_temp_dir().'/opensim-test-'.bin2hex(random_bytes(6)));
mkdir(storage_path('framework/cache'),0700,true);
$app['view']->share('errors',new Illuminate\Support\ViewErrorBag);
$adminAcars=app(Modules\OpenSimAcars\Http\Controllers\Admin\AcarsAdminController::class);
$html=$app->call([$adminAcars,'index'],['request'=>$request])->render();
verify(str_contains($html,'ACARS management') && str_contains($html,'acars-rule-data'),'ACARS admin panel');
echo "PASS ACARS administration rendering.\n";

$active=app(Modules\OpenSimAcars\Services\AcarsDispatchService::class)->getActiveDispatch($pilot);
verify($active['flight_id']===$charterBid->flight_id && $active['aircraft']['id']===$plane->id,'Charter feeds ACARS');
$app->forgetInstance(App\Services\UserService::class);
$tracking=app(Modules\OpenSimAcars\Services\AcarsTelemetryService::class);
$start=['flight_id'=>$charterBid->flight_id,'aircraft_id'=>$plane->id,'dpt_airport_id'=>'LFPG','arr_airport_id'=>'EGLL'];
blockedTravel(fn()=>$tracking->startFlight($pilot,['aircraft_id'=>999]+$start));
blockedTravel(fn()=>$tracking->startFlight($pilot,['arr_airport_id'=>'EDDF']+$start));
Schema::table('pireps',function($t){
    foreach(['airline_id','alt_airport_id','flight_type','level','source','block_off_time','route','notes','route_leg','simbrief_id','planned_distance'] as $name)
        $t->string($name)->nullable();
});
Schema::drop('acars');
Schema::create('acars',function($t){
    $t->string('id')->primary();$t->string('pirep_id');$t->integer('type');$t->timestamps();
    foreach(['source','sim_time','log','altitude_msl','altitude_agl','lat','lon','distance','heading','vs','gs','ias','fuel'] as $name) $t->string($name)->nullable();
});
config(['phpvms.internal_units.distance'=>'nmi']);
DB::beginTransaction();
Schema::create('ranks',function($t){$t->increments('id');$t->boolean('auto_approve_acars');$t->softDeletes();});
Schema::table('users',fn($t)=>$t->integer('rank_id')->default(1));
DB::table('ranks')->insert(['id'=>1,'auto_approve_acars'=>false]);
config(['filesystems.disks.local'=>['driver'=>'local','root'=>storage_path('app')]]);
$live=$tracking->startFlight($pilot,$start);
verify($live->flight_id===$charterBid->flight_id && strlen(DB::table('acars')->value('source'))<=5,'Tracked flight and short source');
$pos=$tracking->recordPosition($live,['phase'=>'boarding','lat'=>48.99,'lon'=>2.5,'fuel_kg'=>1000]);
verify(abs($pos->fuel->toUnit('lbs')-2204.62)<1,'ACARS kilograms converted for stock storage');
$upload=['summary'=>['flight_time_sec'=>3600,'distance_nm'=>190,'fuel_used_kg'=>800],
    'phase_traces'=>['columns'=>['t_ms','lat','lon','agl','msl','ias','gs','vs','pitch','bank','gear','fuel'],
    'departure'=>['started_at'=>now()->toIso8601String(),'sample_hz'=>1,'samples'=>[[0,49,2,0,350,2,2,0,0,0,1,1000]]]]];
$receipt=$tracking->finishFlight($live,$upload);
verify($receipt['trace_stored'] && $tracking->finishFlight($live,$upload)['replayed'],'Trace replay');
$debrief=app(Modules\OpenSimAcars\Http\Controllers\Web\AcarsDebriefController::class)->show($request,$live->id);
verify(strlen($debrief->render())>100,'Recorded debrief content');
DB::table('jgo_acars_flight_telemetry')->where('pirep_id',$live->id)->update([
    'landing_metrics'=>json_encode(['touchdown_vs_fpm'=>-157,'go_around_count'=>0]),
]);
$navigation=app(\Modules\OpenSimThemes\Services\PilotContext::class);
$detail=$navigation->navigation('frontend.pireps.show',$pilot,['pirep'=>$live]);
verify(isset($detail['actions']['opensimacars.debrief.show']),'Owner can open the recorded debrief');
verify(($detail['metrics']['Touchdown']??null)==='-157 fpm' && ($detail['metrics']['Go-arounds']??null)==='0'
    && !isset($detail['metrics']['Impact']),'Debrief separates zero and missing measurements');
verify($receipt['pirep_id']===$live->id,'Filed through stock PIREP service');
DB::rollBack();
echo "PASS ACARS dispatch, booking guards, prefile, position, filing, trace replay and debrief.\n";
DB::table('journal_transactions')->insert(['id'=>'fund','journal_id'=>2,'credit'=>10000000,'post_date'=>now()->subDay()]);
DB::table('bids')->where('aircraft_id',$plane->id)->delete();
$maintenance=app(MaintenanceService::class);
$maintenance->start($plane->id,1,'inspection','Fixture');
$job=DB::table('jetsgo_maintenance_jobs')->first();
verify($job->debit_id && $job->status==='in_progress','Maintenance charged');
blockedTravel(fn()=>$maintenance->resolve($plane->id,1,false,'Premature sign-off',$job->id));
$maintenance->resolve($plane->id,1,true,'Cancel fixture',$job->id);
verify(DB::table('jetsgo_maintenance_jobs')->value('refund_id') && $plane->fresh()->status===App\Models\Enums\AircraftStatus::ACTIVE,'Cancellation releases aircraft and refunds cost');
echo "PASS funded maintenance, sign-off guards and refund.\n";
