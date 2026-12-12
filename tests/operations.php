<?php
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Modules\OpenSimCore\Services\CapabilityRegistry;
use App\Models\Enums\PirepState;

Schema::table('aircraft',function($t){
    foreach(['name','hub_id','simbrief_type','mtow'] as $name) $t->string($name)->nullable();
});
Schema::table('users',function($t){$t->string('curr_airport_id')->nullable();$t->integer('airline_id')->nullable();});
Schema::table('pireps',function($t){$t->string('flight_id')->nullable();$t->string('status')->nullable();$t->timestamp('block_on_time')->nullable();});
Schema::table('bids',fn($t)=>$t->timestamps());
Schema::create('acars',function($t){$t->increments('id');$t->string('pirep_id');$t->integer('type');$t->timestamps();});
Schema::table('flights',function($t){
    foreach(['owner_type','callsign','route_code','alt_airport_id','dpt_time','arr_time','flight_type','route','notes'] as $key) $t->string($key)->nullable();
    foreach(['airline_id','user_id','flight_time','route_leg','level','has_bid'] as $key) $t->integer($key)->nullable();
    $t->float('distance')->nullable();$t->timestamps();
});
Schema::create('flight_subfleet',function($t){$t->string('flight_id');$t->integer('subfleet_id');});
Schema::create('fares',function($t){$t->increments('id');$t->integer('type');$t->boolean('active');$t->integer('capacity');$t->softDeletes();});
foreach(['flight','subfleet'] as $owner) Schema::create($owner.'_fare',function($t)use($owner){
    $t->string($owner.'_id');$t->integer('fare_id');$t->integer('capacity');$t->float('price')->nullable();$t->float('cost')->nullable();
});
DB::table('airlines')->insert(['name'=>'Test Air','icao'=>'XYZ']);
DB::table('subfleets')->insert(['type'=>'A320','name'=>'Fixture','airline_id'=>1]);
DB::table('fares')->insert(['type'=>0,'active'=>true,'capacity'=>180]);
DB::table('subfleet_fare')->insert(['subfleet_id'=>1,'fare_id'=>1,'capacity'=>120]);
DB::table('users')->where('id',1)->update(['curr_airport_id'=>'EGLL','airline_id'=>1,'state'=>App\Models\Enums\UserState::ACTIVE]);
DB::table('flights')->where('id','published')->update(['airline_id'=>1,'flight_time'=>90]);
DB::table('flight_subfleet')->insert(['flight_id'=>'published','subfleet_id'=>1]);
DB::table('airports')->where('id','LFPG')->update(['lat'=>49,'lon'=>2]);
config(['phpvms.internal_units.mass'=>'lbs','phpvms.internal_units.distance'=>'nmi','activitylog.enabled'=>false]);
$app->instance(App\Repositories\SettingRepository::class,new class {
    public bool $simConfigured=false;
    public function retrieve($key) {
        if ($key==='simbrief.api_key' && $this->simConfigured) return 'fixture';
        return match($key) {
            'units.fuel'=>'lbs','units.weight'=>'kg','units.distance'=>'nmi',
            'pireps.restrict_aircraft_to_rank','simbrief.block_aircraft','bids.allow_multiple_bids'=>false,
            'bids.block_aircraft','pilots.only_flights_from_current','pireps.only_aircraft_at_dpt_airport'=>true,
            default=>throw new RuntimeException('Use setting default'),
        };
    }
});
$app->instance(App\Services\UserService::class,new class {
    public bool $access = true;
    public function getAllowableSubfleets($pilot) { return $this->access ? App\Models\Subfleet::all() : collect(); }
});
$registry = app(CapabilityRegistry::class);
$hangar = $registry->resolve('fleet.registry');
$roster = $registry->resolve('pilot.assignments');
$dispatch = $registry->resolve('flight.dispatch');
$pilot = App\Models\User::findOrFail(1);
$tail = ['registration_mode'=>'manual','registration'=>'N123AB','airport_id'=>'EGLL','icao'=>'A320','name'=>'Test',
    'subfleet_id'=>1,'status'=>App\Models\Enums\AircraftStatus::ACTIVE,'seats'=>120];
$plane = $hangar->createAircraft($tail,1);
verify($plane->registration==='N123AB' && $hangar->seats($plane->id)===120,'Manual registration and profile');
try { $hangar->createAircraft($tail,1); throw new LogicException('Duplicate tail'); } catch(ValidationException $expected) {}
verify($hangar->createAircraft(['registration_mode'=>'auto']+$tail,1)->registration==='OS-AAA','Sequence');
app(App\Services\UserService::class)->access=false;
$desk=app('horizon.desk');
verify($desk->departures($pilot,'EGLL')['bands']===[],'No departures for inaccessible aircraft');
verify($roster->generate($pilot)===0,'No access to assigned fleet');
app(App\Services\UserService::class)->access=true;
$picks=$desk->departures($pilot,'EGLL');
verify(array_keys($picks['bands']??[])===[180] && $picks['bands'][180][0]['flight']->id==='published','Three hour band isolates eligible departure');
DB::table('flights')->where('id','published')->update(['flight_time'=>60]);
verify(array_keys($desk->departures($pilot,'EGLL')['bands'])===[90],'Short departures stay in the 90 minute band');
DB::table('flights')->where('id','published')->update(['flight_time'=>151]);
verify(array_keys($desk->departures($pilot,'EGLL')['bands'])===[300],'Long departures stay in the five hour band');
DB::table('flights')->where('id','published')->update(['flight_time'=>90]);
DB::table('flights')->where('id','published')->update(['dpt_airport_id'=>'LPPT','arr_airport_id'=>'EGLL']);
$idea=$desk->departures($pilot,'EGLL')['bands'][180][0]??null;
verify(!empty($idea['suggestion']),'Reverse leg labelled as a free route idea');
DB::table('flights')->where('id','published')->update(['dpt_airport_id'=>'EGLL','arr_airport_id'=>'LPPT']);
verify($roster->generate($pilot)===1 && $roster->generate($pilot)===0,'Only eligible sectors assigned once');
DB::table('pireps')->insert(['id'=>'roster-pirep','user_id'=>1,'flight_id'=>'published','state'=>PirepState::ACCEPTED,
    'dpt_airport_id'=>'EGLL','arr_airport_id'=>'LPPT','flight_number'=>'123','submitted_at'=>now('UTC')]);
$roster->reconcile(1);
verify(DB::table('jetsgo_assignments')->value('status')==='completed','Accepted sector');
Schema::create('simbrief',function($t){$t->increments('id');$t->integer('aircraft_id');$t->string('pirep_id')->nullable();});
verify($registry->resolve('points.recovery')->process(1,true), 'Assignment points recovery');
verify(DB::table('jetsgo_pilot_points')->where('category','assignment')->where('pirep_id','roster-pirep')->whereNull('revoked_at')->count()===1,'One assignment award');
DB::table('pireps')->where('id','roster-pirep')->update(['state'=>PirepState::REJECTED]);
$roster->hourly();
verify(DB::table('jetsgo_assignments')->value('status')==='assigned','Reversed completion');
verify($registry->resolve('points.recovery')->process(1,true), 'Roster reversal sync');
verify(!DB::table('jetsgo_pilot_points')->where('category','assignment')->whereNull('revoked_at')->exists(),'Reversed roster points');
$payload=['dpt_airport_id'=>'EGLL','arr_airport_id'=>'LFPG','aircraft_id'=>$plane->id,'flight_type'=>'C',
          'planning_minutes'=>60,'request_key'=>(string)Illuminate\Support\Str::uuid()];
try { $dispatch->dispatch($pilot,$payload); throw new LogicException('Second bid accepted'); } catch(ValidationException $expected) {}
DB::table('bids')->where('user_id',1)->delete();
$invalid = ['arr_airport_id'=>'ZZZZ'] + $payload;
try { $dispatch->dispatch($pilot,$invalid); throw new LogicException('Unknown station'); } catch(ValidationException $expected) {}
verify(DB::table('jetsgo_dispatches')->count()===0,'Failed dispatch rolled back');
$booked = $dispatch->dispatch($pilot,$payload);
try {
    $dispatch->dispatch($pilot,['planning_minutes'=>77]+$payload);
    throw new LogicException('Reused request key with modified parameters');
} catch(ValidationException $expected) {}
$repeat = $dispatch->dispatch($pilot,$payload);
verify($booked['bid']->id===$repeat['bid']->id && DB::table('bids')->count()===1,'Idempotent dispatch');
verify(DB::table('flight_fare')->value('capacity')===120 && !$booked['flight']->visible,'Private dispatch with configured fare');
verify(count($registry->resolve('dispatch.loadsheet')->plan(1,$booked['bid']->id,['pax_count'=>130],false)['warnings'])>0,'Configured cabin warning');
echo "PASS fleet creation, roster eligibility, completion reversal, private dispatch, retries and cabin handoff.\n";

// Render controller output without the stock navigation bootstrapping unrelated host services.
$app['view']->getFinder()->prependLocation(__DIR__.'/views');
$app['view']->getFinder()->flush();
$app['view']->share('errors', new Illuminate\Support\ViewErrorBag());
foreach(['frontend.simbrief.generate','frontend.simbrief.briefing','frontend.simbrief.prefile','frontend.flights.bids','frontend.flights.show','admin.aircraft.index','admin.aircraft.edit'] as $name) {
    Illuminate\Support\Facades\Route::get('/fixture/'.$name.'/{id?}',fn()=>null)->name($name);
}
$app['router']->getRoutes()->refreshNameLookups();
Illuminate\Http\Request::macro('validate',function($rules){
    return validator($this->all(),$rules)->validate();
});
$request = Illuminate\Http\Request::create('/');
$request->setUserResolver(fn()=>$pilot);
Illuminate\Support\Facades\Auth::setUser($pilot);
$controller = app(Modules\OpenSimDispatch\Http\Controllers\DispatchController::class);
$html = $controller->index($request)->render();
verify(str_contains($html,'Gate assignments') && str_contains($html,'Plan booked load') && str_contains($html,'N123AB'),'Dispatch renders local aircraft and other modules');
$fleet = app(Modules\OpenSimHangar\Http\Controllers\Admin\FleetController::class);
$html = $fleet->index($request,$hangar)->render();
verify(str_contains($html,'Test Air') && str_contains($html,'N123AB'),'Hangar renders airline and aircraft');
config(['laratrust'=>require $stock.'/config/laratrust.php']);
Schema::create('roles',function($t){$t->increments('id');$t->string('name');});
Schema::create('role_user',function($t){$t->integer('user_id');$t->integer('role_id');$t->string('user_type');});
$assignment = app(Modules\OpenSimRoster\Http\Controllers\AssignmentController::class);
$html = $assignment->index($request,app(Modules\OpenSimRoster\Services\AssignmentSchema::class))->render();
verify(str_contains($html,'Review flight'),'Roster renders scheduled flight');

Schema::table('subfleets',function($t) {
    foreach(['simbrief_type','hub_id','fuel_type','cargo_capacity','fuel_capacity','gross_weight','cost_block_hour','cost_delay_minute'] as $name) $t->string($name)->nullable();
});
$input = Illuminate\Http\Request::create('/admin/opensim-fleet/subfleets','POST',[
    'airline_id'=>1,'subfleet_type'=>'B738','subfleet_name'=>'Test Boeing','default_seats'=>162,
]);
$input->setUserResolver(fn()=>$pilot);
$input->setLaravelSession($app['session']->driver());
$app['redirect']->setSession($app['session']->driver());
$fleet->createSubfleet($input,$hangar);
verify(DB::table('subfleets')->where('type','B738')->value('airline_id')===1,'Selected airline owns new subfleet');
verify(str_contains($fleet->specifications($request,$hangar)->render(),'Test Boeing'),'Specifications persisted');
verify(str_contains($assignment->admin($request,app(Modules\OpenSimRoster\Services\AssignmentSchema::class))->render(),'EGLL'),'Roster management');
verify(str_contains($controller->admin()->render(),'LFPG'),'Dispatch history');
echo "PASS admin and pilot content rendering, airline selection and subfleet creation.\n";
