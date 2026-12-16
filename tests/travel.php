<?php
use Illuminate\Support\Facades\{DB,Schema,Route,Auth};
use Illuminate\Validation\ValidationException;
use App\Models\{Aircraft,User,Airline,Bid};
use Modules\OpenSimCharter\Services\{CharterBooking,CharterGeneratorService,CharterRunwayService};
use Modules\OpenSimCore\Services\CapabilityRegistry;
function blockedTravel(callable $fn) {
    try { $fn(); throw new LogicException('Expected validation failure'); }
    catch (ValidationException $e) { return $e->errors(); }
}
$registry=app(CapabilityRegistry::class);
$pilot=User::findOrFail(1);
Auth::setUser($pilot);
$jump=$registry->resolve('travel.pilot');
$move=$registry->resolve('travel.aircraft');
Schema::table('users',fn($t)=>$t->timestamps());
config(['phpvms.internal_units.fuel'=>'lbs']);
Schema::table('aircraft',fn($t)=>$t->timestamp('landing_time')->nullable());
verify(!$desk->planning()['configured'] && $desk->current($pilot)['action']==='Review flight','No SimBrief action without a key');
$pilotLinks=app(\Modules\OpenSimThemes\Services\PilotContext::class);
$otherReport=new \App\Models\Pirep();
$otherReport->user_id=2;
verify(!$pilotLinks->navigation('frontend.pireps.show',$pilot,['pirep'=>$otherReport])['actions'],'No debrief links on another pilot report');
$detail=fn()=>$pilotLinks->navigation('frontend.flights.show',$pilot,['flight'=>$booked['flight']]);
verify(!isset($detail()['actions']['next']),'Flight detail hides SimBrief without a configured key');
verify(!$pilotLinks->navigation('frontend.profile.show',$pilot,['user'=>(object)['id'=>2]])['actions'],'No account links on another profile');
verify(!$pilotLinks->navigation('typerating-exams.take',$pilot,[])['actions'],'Do not interrupt an exam');
Schema::table('simbrief',function($t){$t->integer('user_id')->nullable();$t->string('flight_id')->nullable();$t->timestamps();});
$settings=app(App\Repositories\SettingRepository::class);
$settings->simConfigured=true;
$plan=['user_id'=>2,'aircraft_id'=>$plane->id,'flight_id'=>$booked['flight']->id,'created_at'=>now()->subDay()];
DB::table('simbrief')->insert($plan);
verify($desk->current($pilot)['action']==='Prepare SimBrief','Another pilot plan is ignored');
verify(($detail()['actions']['next'][1]??null)==='Prepare SimBrief','Flight detail ignores other pilot plans');
DB::table('simbrief')->insert(['user_id'=>1]+$plan);
verify($desk->current($pilot)['action']==='Review saved briefing','Old plan labelled separately');
DB::table('simbrief')->where('user_id',1)->update(['created_at'=>now()->addSecond()]);
verify($desk->current($pilot)['action']==='Open briefing','Current pilot and matching bid plan');
verify(($detail()['actions']['next'][1]??null)==='Open briefing','Flight detail opens matching plan');
Bid::query()->delete();
verify($desk->current($pilot)===null,'No booking or active report means no resume prompt');
$settings->simConfigured=false;
DB::table('simbrief')->delete();
Schema::create('journals',function($t){
    $t->increments('id');$t->string('currency');$t->integer('balance')->default(0);$t->morphs('morphed');$t->timestamps();
});
Schema::create('journal_transactions',function($t){
    $t->string('id')->primary();$t->integer('journal_id');
    foreach(['credit','debit'] as $name)$t->integer($name)->nullable();
    foreach(['currency','tags','ref_model','ref_model_id','memo','transaction_group','post_date'] as $name)$t->string($name)->nullable();
    $t->timestamps();
});
foreach([User::class,Airline::class] as $class){
    DB::table('journals')->insert(['morphed_type'=>$class,'morphed_id'=>1,'currency'=>'USD']);
}
config(['money'=>require $stock.'/config/money.php']);
App\Models\JournalTransaction::observe(App\Models\Observers\JournalTransactionObserver::class);
$fare=$jump->quote($pilot,'LFPG');
blockedTravel(fn()=>$jump->confirm($pilot,$fare));
verify($pilot->fresh()->curr_airport_id==='EGLL','Insufficient funds rollback');
DB::table('journal_transactions')->insert(['id'=>'seed','journal_id'=>1,'credit'=>500000,'post_date'=>now()->subDay()]);
DB::statement("CREATE TRIGGER reject_credit BEFORE INSERT ON journal_transactions WHEN NEW.journal_id=2 BEGIN SELECT RAISE(ABORT,'fixture credit failed'); END");
try { $jump->confirm($pilot,$fare); throw new LogicException('Unexpected credit'); }
catch(Illuminate\Database\QueryException $e){verify(str_contains($e->getMessage(),'fixture credit failed'),$e->getMessage());}
verify(DB::table('journal_transactions')->count()===1 && DB::table('jetsgo_jumpseat_travels')->count()===0 && $pilot->fresh()->curr_airport_id==='EGLL','Failure rolls back movement, receipt and debit');
DB::statement('DROP TRIGGER reject_credit');
$stale=$jump->quote($pilot,'LFPG');
DB::table('jetsgo_jumpseat_quotes')->where('id',$stale)->update(['expires_at'=>now()->subHour()]);
blockedTravel(fn()=>$jump->confirm($pilot,$stale));
$foreign=clone $pilot;
$foreign->id=2;
try { $jump->confirm($foreign,$fare); throw new LogicException('Other pilot used fare'); }
catch (Symfony\Component\HttpKernel\Exception\HttpException $e) { verify($e->getStatusCode()===404,'Foreign quote concealed'); }
DB::statement("CREATE TRIGGER reject_points BEFORE INSERT ON jetsgo_point_spends BEGIN SELECT RAISE(ABORT,'points offline'); END");
try { $jump->confirm($pilot,$fare); throw new LogicException('Failed points write allowed movement'); }
catch (Illuminate\Database\QueryException $e) { verify(str_contains($e->getMessage(),'points offline'),'Expected points write failure'); }
DB::statement('DROP TRIGGER reject_points');
verify($pilot->fresh()->curr_airport_id==='EGLL' && DB::table('journal_transactions')->count()===1,'Points failure rolls back travel');
$receipt=$jump->confirm($pilot,$fare);
verify($receipt->id===$jump->confirm($pilot,$fare)->id && $pilot->fresh()->curr_airport_id==='LFPG','Jumpseat retries');
DB::table('jetsgo_transfer_settings')->where('key','policy')->update(['value'=>json_encode(['pricing_mode'=>'fixed','fixed_amount_minor'=>1250])]);
$pilot->refresh();
$quote=$move->createQuote($pilot,$plane->id);
$bid=Bid::create(['user_id'=>1,'aircraft_id'=>$plane->id,'flight_id'=>'published']);
blockedTravel(fn()=>$move->confirm($pilot,$quote));
$bid->delete();
DB::table('jetsgo_transfer_settings')->where('key','policy')->update(['value'=>json_encode(['pricing_mode'=>'fixed','fixed_amount_minor'=>9999])]);
blockedTravel(fn()=>$move->confirm($pilot,$quote));
DB::table('jetsgo_transfer_settings')->where('key','policy')->update(['value'=>json_encode(['pricing_mode'=>'fixed','fixed_amount_minor'=>1250])]);
$transfer=$move->confirm($pilot,$quote);
verify($transfer->id===$move->confirm($pilot,$quote)->id && $plane->fresh()->airport_id==='LFPG','Transfer retries');
verify(DB::table('journal_transactions')->count()===5 && DB::table('journals')->sum('balance')===500000,'Paired ledger entries');
verify($registry->resolve('fleet.registry')->referenceMtowKg('a320')===78000.0,'Hangar reference in kg');
verify($receipt->fresh()->points_synced_at && $transfer->fresh()->points_synced_at, 'Travel points synced');
$jump->retryPoints();
$move->retryPoints();
verify(DB::table('jetsgo_point_spends')->count()===2, 'One spend per movement');
verify((int)DB::table('jetsgo_pilot_points')->whereIn('category',['jumpseat','aircraft_transfer'])->whereNull('revoked_at')->sum('points')===-45,'Both travel costs posted once');
$app->instance(CapabilityRegistry::class, new CapabilityRegistry);
verify($jump->pointsCost()===0, 'No points required without Operations');
$app->instance(CapabilityRegistry::class, $registry);
echo "PASS paid travel, credit failure rollback, availability and retry protection.\n";

Route::get('/dashboard',fn()=>null)->name('frontend.dashboard.index');
$app['router']->getRoutes()->refreshNameLookups();
$board=app(Modules\OpenSimCharter\Http\Controllers\BoardController::class);
$admin=app(Modules\OpenSimCharter\Http\Controllers\AdminCharterController::class);
$screen=app(CharterRunwayService::class);
DB::table('jetsgo_fleet_profiles')->where('aircraft_id',$plane->id)->update(['seats'=>85]);
verify(\Modules\OpenSimCharter\Services\CharterValidationService::limits($plane)['seats']===85, 'Charter uses Hangar cabin limit');
$app->instance(CapabilityRegistry::class,new CapabilityRegistry);
verify(\Modules\OpenSimCharter\Services\CharterValidationService::limits($plane)['seats']===120, 'Charter uses stock fare without Hangar');
$app->instance(CapabilityRegistry::class,$registry);
DB::table('jetsgo_fleet_profiles')->where('aircraft_id',$plane->id)->update(['seats'=>120]);
$plane->refresh();
verify($screen->issues($plane,'LFPG','EGLL')!==[],'Missing runway data blocks publication');
foreach (['EGLL','LFPG'] as $airport) {
    $runway=Illuminate\Http\Request::create('/admin/charters/runways','POST',[
        'airport_id'=>$airport,'designator'=>'09','length_m'=>3200,'width_m'=>45,'surface'=>'PAVED','closed'=>0,
    ]);
    $runway->setUserResolver(fn()=>$pilot);
    $admin->saveRunway($runway);
}
verify(str_contains($admin->runways(request())->render(),'3200'),'Runway configuration renders');
$options=['origin'=>'LFPG','destination'=>'EGLL','aircraft_id'=>$plane->id,'posted_by_user_id'=>1,'category'=>'vip'];
$mission=CharterGeneratorService::generateRandom($options);
$blockedDuplicate = false;
try {
    CharterGeneratorService::generateRandom($options);
} catch (RuntimeException $error) {
    $blockedDuplicate = str_contains($error->getMessage(), 'unassigned');
}
verify($blockedDuplicate, 'A fixed tail cannot be advertised twice');
$duplicate = $mission->replicate();
$duplicate->save();
CharterGeneratorService::cleanInvalidOrExpired();
verify($mission->fresh()->status === 'open' && ($duplicate->fresh()->status !== 'open'
    || $duplicate->fresh()->aircraft_id !== $mission->aircraft_id), 'Review preserves the first valid assignment only');
verify(str_contains($board->index()->render(),e($mission->title)) && str_contains($board->show($mission->id)->render(),'Reserve charter'),'Charter board and details');
$booking=app(CharterBooking::class);
DB::table('opensim_charter_runways')->where('airport_id','EGLL')->update(['closed'=>true]);
blockedTravel(fn()=>$booking->accept($pilot,$mission->id));
DB::table('opensim_charter_runways')->where('airport_id','EGLL')->update(['closed'=>false,'lda_m'=>800]);
blockedTravel(fn()=>$booking->accept($pilot,$mission->id));
DB::table('opensim_charter_runways')->where('airport_id','EGLL')->update(['lda_m'=>3000]);
DB::table('airports')->where('id','EGLL')->update(['lon'=>160]);
app()->forgetInstance(Modules\OpenSimCharter\Services\CharterRangeService::class);
blockedTravel(fn()=>$booking->accept($pilot,$mission->id));
DB::table('airports')->where('id','EGLL')->update(['lon'=>0]);
app()->forgetInstance(Modules\OpenSimCharter\Services\CharterRangeService::class);
$charterBid=$booking->accept($pilot,$mission->id);
verify($booking->accept($pilot,$mission->id)->id===$charterBid->id && Bid::count()===1,'One booking per charter');
verify(DB::table('flight_fare')->where('flight_id',$charterBid->flight_id)->sum('capacity')===$mission->pax_count,'Charter manifest preserved');
$booking->cancel($pilot,$mission->id);
verify(!Bid::count() && $mission->fresh()->status==='open','Release returns charter to board');
$charterBid=$booking->accept($pilot,$mission->id);
$report=App\Models\Pirep::findOrFail('roster-pirep');
DB::table('pireps')->where('id',$report->id)->update(['flight_id'=>$charterBid->flight_id,'aircraft_id'=>$plane->id,
    'dpt_airport_id'=>'LFPG','arr_airport_id'=>'EGLL','state'=>App\Models\Enums\PirepState::ACCEPTED]);
$booking->reconcile((object)['pirep'=>$report->fresh()]);
verify($mission->fresh()->status==='completed','Accepted charter credited');
echo "PASS operator runways, charter generation, revalidation, retries, release and report matching.\n";

$request->setUserResolver(fn()=>$pilot);
$jumpController=app(Modules\OpenSimDeadhead\Http\Controllers\JumpseatController::class);
$moveController=app(Modules\OpenSimReposition\Http\Controllers\AircraftTransferController::class);
$moveAdmin=app(Modules\OpenSimReposition\Http\Controllers\TransferAdminController::class);
foreach ([$jumpController,$moveController,$moveAdmin,$admin] as $page) {
    $html=$app->call([$page,'index'],['request'=>$request])->render();
    verify(str_contains($html,'LFPG'),'Operational content rendering for '.$page::class);
}
verify(str_contains($app->call([$jumpController,'admin'])->render(),'LFPG'),'Travel admin content');

verify(str_contains($app->call([$moveController,'review'],['request'=>$request,'quote'=>$quote])->render(),'LFPG'),'Transfer quote view');
verify(str_contains($app->call([$jumpController,'review'],['request'=>$request,'quote'=>$fare])->render(),'LFPG'),'Passenger quote view');
foreach(['settings','audit','profiles','generateForm','create'] as $method) {
    verify(strlen($app->call([$admin,$method])->render())>100,'Admin renders '.$method);
}
echo "PASS passenger and transfer receipts and charter administration views.\n";
