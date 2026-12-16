<?php
// Isolated integration checks using stock phpVMS classes and SQLite fixtures.
// Does not replace clean-install HTTP/MySQL acceptance.
$stock = $argv[1] ?? throw new RuntimeException('Pass stock phpVMS root');
require $stock.'/vendor/autoload.php';
$targets = array_slice($argv,2);
$known = array_column(json_decode(file_get_contents(__DIR__.'/../suite.json'), true)['modules'], 'module');
verify(!array_diff($targets,$known) && count($targets)<=2, 'Pass one feature or one integration pair');
$enabled = array_merge(['OpenSimCore'], $targets);
spl_autoload_register(function($class) use ($targets,$enabled) {
    if ($targets && str_starts_with($class,'Modules\\') && !in_array(explode('\\',$class)[1],$enabled,true)) return;
    if(str_starts_with($class, 'Modules\\OpenSim')) {
        $file = __DIR__.'/../modules/'.str_replace('\\','/',substr($class,8)).'.php';
        if(is_file($file)) require $file;
    }
});
function verify($condition, $message) { if(!$condition) throw new RuntimeException($message); }
$app = new Illuminate\Foundation\Application($stock);
Illuminate\Container\Container::setInstance($app);
Illuminate\Support\Facades\Facade::setFacadeApplication($app);
$app->instance('config',new Illuminate\Config\Repository([
    'app'=>['key'=>'base64:'.base64_encode(str_repeat('x',32)), 'locale'=>'en','name'=>'Fixture Airline'],
    'database'=>['default'=>'sqlite','connections'=>['sqlite'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'','foreign_key_constraints'=>true]]],
    'view'=>['paths'=>[$stock.'/resources/views/layouts/seven',$stock.'/resources/views'], 'compiled'=>sys_get_temp_dir()],
    'cache'=>['default'=>'array','stores'=>['array'=>['driver'=>'array']]],
    'hashing'=>['driver'=>'bcrypt'],
    'session'=>['driver'=>'array','path'=>'/','domain'=>null,'secure'=>false],
    'auth'=>['defaults'=>['guard'=>'web'],'guards'=>['web'=>['driver'=>'session','provider'=>'users']], 'providers'=>['users'=>['driver'=>'eloquent','model'=>App\Models\User::class]]],
]));
$app->instance('request',Illuminate\Http\Request::create('http://localhost'));
foreach([
    Illuminate\Events\EventServiceProvider::class, Illuminate\Routing\RoutingServiceProvider::class,
    Illuminate\Database\DatabaseServiceProvider::class, Illuminate\Filesystem\FilesystemServiceProvider::class,
    Illuminate\Pagination\PaginationServiceProvider::class, Illuminate\View\ViewServiceProvider::class, Illuminate\Translation\TranslationServiceProvider::class,
    Illuminate\Validation\ValidationServiceProvider::class, Illuminate\Cache\CacheServiceProvider::class,
    Illuminate\Session\SessionServiceProvider::class, Illuminate\Auth\AuthServiceProvider::class,
    Illuminate\Hashing\HashServiceProvider::class, Illuminate\Cookie\CookieServiceProvider::class,
    Modules\OpenSimCore\Providers\OpenSimCoreServiceProvider::class,
    Modules\OpenSimCrewlink\Providers\SharedCockpitServiceProvider::class,
    Modules\OpenSimAcademy\Providers\TypeRatingExamsServiceProvider::class,
    Modules\OpenSimStandplan\Providers\StandplanServiceProvider::class,
    Modules\OpenSimLoadsheet\Providers\LoadsheetServiceProvider::class,
    Modules\OpenSimHangar\Providers\OpenSimHangarServiceProvider::class,
    Modules\OpenSimRoster\Providers\AssignmentsServiceProvider::class,
    Modules\OpenSimDispatch\Providers\DispatchServiceProvider::class,
    Modules\OpenSimDeadhead\Providers\JumpseatServiceProvider::class,
    Modules\OpenSimReposition\Providers\OpenSimRepositionServiceProvider::class,
    Modules\OpenSimCharter\Providers\OpenSimCharterServiceProvider::class,
    Modules\OpenSimAtlas\Providers\PilotPassportServiceProvider::class,
    Modules\OpenSimLogbook\Providers\PilotLogbookServiceProvider::class,
    Modules\OpenSimChallenges\Providers\OpenSimChallengesServiceProvider::class,
    Modules\OpenSimOperations\Providers\OpenSimOperationsServiceProvider::class,
    Modules\OpenSimThemes\Providers\OpenSimThemesServiceProvider::class,
    Modules\OpenSimAcars\Providers\OpenSimAcarsServiceProvider::class,
    Modules\OpenSimCabin\Providers\PaxExperienceServiceProvider::class,
] as $provider) {
    if ($targets && str_starts_with($provider,'Modules\\') && !in_array(explode('\\',$provider)[1],$enabled,true)) continue;
    $app->register($provider);
}
config(['phpvms.airport_lookup'=>App\Services\AirportLookup\VaCentralLookup::class,
    'phpvms.metar_lookup'=>App\Services\Metar\AviationWeather::class]);
$app->register(App\Providers\BindServiceProviders::class);
$app->boot();
app('view')->share('errors', new Illuminate\Support\ViewErrorBag());
// This isolated provider harness does not boot the stock route service provider.
$app['router']->resource('admin/airports', App\Http\Controllers\Admin\AirportController::class)
    ->only(['index','create','edit'])->names('admin.airports')->register();
verify(app('view')->exists('app') && app('view')->exists('admin.app'), 'Stock frontend and admin layouts resolve');
verify(Illuminate\Support\Facades\Schema::getTableListing()===[], 'Provider boot must not create tables');
foreach(glob(__DIR__.'/../modules/*/Database/migrations/*.php') as $path) {
    if ($targets && !in_array(basename(dirname($path,3)), $enabled,true)) continue;
    if (str_contains($path,'OpenSimHangar')) {
        if (!$targets) continue; // Full fixtures are installed below.
        foreach (['airlines','subfleets','aircraft'] as $name) {
            Illuminate\Support\Facades\Schema::create($name,function($table) {
                $table->increments('id'); $table->integer('airline_id')->nullable();
                $table->integer('subfleet_id')->nullable(); $table->softDeletes();
            });
        }
    }
    $migration=require $path; $migration->up(); $migration->up();
}
if ($targets) {
    $available=app(Modules\OpenSimCore\Services\CapabilityRegistry::class)->available();
    verify(!array_diff($targets,$available) && !array_diff($available,$targets),'Exactly the requested providers registered');
    $connections = app(Modules\OpenSimCore\Services\DependencyHealth::class)->integrations(app(Modules\OpenSimCore\Services\CapabilityRegistry::class));
    verify(count(array_filter($connections, fn($row) => !$row['missing'])) === count($targets)-1, 'Expected one connection per tested pair or zero in isolation');
    $tools = app(Modules\OpenSimCore\Services\PilotTools::class)->groups();
    foreach ($tools as $group) foreach ($group as $routeName=>$tool) {
        verify($app['router']->has($routeName),'Only available pilot tools');
    }
    $app['router']->getRoutes()->refreshNameLookups();
    if ($targets===['OpenSimThemes']) {
        $desk=app('horizon.desk');
        verify(array_keys($desk->groups()['My flying']??[])===['opensimthemes.career','opensimthemes.statistics'] && count($desk->groups())===1 && !$desk->planning()['configured'],'Standalone Horizon without optional tools');
        verify($desk->summary(new App\Models\User(),null,null)===[],'Disabled modules need no tables');
    }
    foreach ($targets as $only) {
        $routes=0;
        foreach ($app['router']->getRoutes() as $route) {
            if (!str_contains($route->getActionName(),$only)) continue;
            verify(in_array(str_starts_with($route->uri(),'api/') ? 'api.auth' : 'auth',$route->gatherMiddleware()),'Missing auth');
            if(str_starts_with($route->uri(),'admin/')) verify(in_array('role:admin',$route->gatherMiddleware()),'Missing admin guard');
            [$controller,$method]=explode('@',$route->getActionName());
            verify(is_callable([app($controller),$method]),'Unresolved controller');
            $routes++;
        }
        verify($routes>0,'Missing module routes');
        echo "PASS $only with Core, $routes routes and repeatable migrations.\n";
    }
    return;
}
verify(Illuminate\Support\Facades\DB::table('type_rating_exams')->count()===0,'No airline-specific exams seeded');
Illuminate\Support\Facades\Schema::create('typeratings', function($t){$t->increments('id');$t->string('name');$t->string('type');$t->boolean('active')->default(true);});
Illuminate\Support\Facades\Schema::create('typerating_user', function($t){$t->unsignedInteger('typerating_id');$t->unsignedInteger('user_id');});
Illuminate\Support\Facades\Schema::create('users',function($t){$t->increments('id');$t->string('name');$t->integer('flight_time')->default(0);$t->softDeletes();});
Illuminate\Support\Facades\DB::table('users')->insert(['id'=>1,'name'=>'Host']);
Illuminate\Support\Facades\Schema::create('pireps',function($t){
    $t->string('id')->primary();$t->unsignedInteger('user_id');$t->integer('state');$t->string('flight_number');
    $t->string('dpt_airport_id');$t->string('arr_airport_id');$t->float('landing_rate')->nullable();$t->integer('score')->nullable();
    $t->integer('planned_flight_time')->nullable();$t->integer('flight_time')->nullable();$t->timestamp('submitted_at')->nullable();$t->softDeletes();
});
Illuminate\Support\Facades\Schema::create('pirep_field_values',function($t){$t->increments('id');$t->string('pirep_id');$t->string('slug');$t->integer('source');$t->string('value');});
foreach($app['router']->getRoutes() as $route) {
    $action=$route->getActionName();
    if(!str_contains($action,'OpenSim')) continue;
    verify(in_array(str_starts_with($route->uri(),'api/') ? 'api.auth' : 'auth',$route->gatherMiddleware()),'Route must require login: '.$route->uri());
    if(preg_match('/destroy|cancel|accept|submit|store|update|purge/i',$action)) {
        verify(!in_array('GET',$route->methods()),'Mutation over GET: '.$action);
    }
}
$bindings = app(Modules\OpenSimCore\Services\CapabilityRegistry::class)->available();
$app['router']->getRoutes()->refreshNameLookups();
foreach (['options','airports','reserve','join','quote','confirm'] as $action) {
    $route = $app['router']->getRoutes()->getByName('opensimacars.api.booking.'.$action);
    $method = in_array($action, ['options','airports'], true) ? 'GET' : 'POST';
    verify($route && $route->methods()[0] === $method && in_array('api.auth',$route->middleware(),true), 'Authenticated ACARS booking '.$action);
}
verify(!app('view')->exists('vaevents::index'), 'No airline event templates in stock fixture');
$fallback = app(Modules\OpenSimChallenges\Events\Http\Controllers\EventController::class)->index(request());
verify($fallback->getTargetUrl() === route('opensimchallenges.index'), 'Events fall back to the suite challenge board');
verify(count($bindings) === 21 && ($bindings['flight.airports'] ?? null) === 'OpenSimDispatch', 'Suite capabilities include the airport directory');
$app->instance('modules',new class {
    public function find($name){return $name==='SharedCockpit' ? new class {public function isEnabled(){return true;}} : null;}
});
try {app(Modules\OpenSimCore\Services\FeatureActivation::class)->assertNoLegacyModule('SharedCockpit');throw new RuntimeException('Conflict accepted');} catch(LogicException $expected) {}

// Role checks are controlled test doubles; business models and persistence are stock.
class PilotFixture extends App\Models\User {
    public function hasRole(string|array|BackedEnum $name, mixed $team=null, bool $requireAll=false):bool {return false;}
    public function can($abilities,$arguments=[]) {return false;}
}
Illuminate\Support\Facades\Schema::create('flights',function($t){$t->string('id')->primary();$t->string('arr_airport_id');$t->boolean('active')->default(true);$t->boolean('visible')->default(true);$t->date('start_date')->nullable();$t->date('end_date')->nullable();$t->integer('days')->default(0);$t->softDeletes();});
Illuminate\Support\Facades\Schema::create('bids',function($t){
    $t->increments('id');
    $t->integer('user_id');
    $t->string('flight_id');
    $t->integer('aircraft_id')->nullable();
});
$host=new PilotFixture; $host->setRawAttributes(['id'=>1,'name'=>'Host']);
$guest=new PilotFixture; $guest->setRawAttributes(['id'=>2,'name'=>'Guest']);
$other=new PilotFixture; $other->setRawAttributes(['id'=>3,'name'=>'Other']);
$service=Modules\OpenSimCrewlink\Services\SharedCockpitService::class;
$listing=$service::createListing(['dpt_airport_id'=>'EGLL','arr_airport_id'=>'LFPG','aircraft_type'=>'A320','simulator'=>'MSFS','connection_tool'=>'Voice','departure_time'=>now('UTC')->addDay()->toDateTimeString()], $host);
verify($service::getStats()['active_pilots']===1,'Real host count, no synthetic pilots');
$application=$service::submitRequest($listing->id,[], $guest);
try {$service::submitRequest($listing->id,[],$guest);throw new LogicException('Duplicate request accepted');}catch(Exception $e){verify(!($e instanceof LogicException),'Duplicate request prevented');}
try {$service::acceptRequest($listing->id,$application->id,$other);throw new LogicException('Non-owner accepted');}catch(Exception $e){verify(!($e instanceof LogicException),'Ownership enforced');}
$paired=$service::acceptRequest($listing->id,$application->id,$host);
verify($paired->status==='paired' && (int)$paired->paired_user_id===2,'Pairing accepted atomically');
$service::cancelListing($listing->id,$host);
verify($application->fresh()->status==='declined','Cancellation reconciles requests');

$exam=Modules\OpenSimAcademy\Models\Exam::create(['title'=>'Fixture exam','aircraft_icao'=>'A320','pass_percentage'=>80,'time_limit_mins'=>10,'is_active'=>true]);
$question=Modules\OpenSimAcademy\Models\ExamQuestion::create(['exam_id'=>$exam->id,'question'=>'Fixture question','option_a'=>'A','option_b'=>'B','option_c'=>'C','option_d'=>'D','correct_option'=>'A','order'=>1]);
$controller=new Modules\OpenSimAcademy\Http\Controllers\ExamController;
Illuminate\Support\Facades\Auth::setUser($host);
$request=Illuminate\Http\Request::create('/exams/take/'.$exam->id,'GET',[],[],[],['HTTP_ACCEPT'=>'application/json']);
$response=$controller->take($request,$exam)->getData(true);
verify(!array_key_exists('correct_option',$response['questions'][0]),'Answers not disclosed before submission');
$award=app(Modules\OpenSimAcademy\Services\QualificationAward::class);
Illuminate\Support\Facades\DB::table('typeratings')->insert(['id'=>1,'name'=>'Fixture rating','type'=>'A320','active'=>1]);
$exam->update(['typerating_id'=>1]);
$result=['score'=>1,'total_questions'=>1,'percentage'=>100,'passed'=>true,'answers'=>[],'completed_at'=>now('UTC')];
$award->record($exam,$host,$result);$award->record($exam,$host,$result);
verify(Illuminate\Support\Facades\DB::table('typerating_user')->count()===1,'Retakes do not duplicate qualifications');
$before=Modules\OpenSimAcademy\Models\ExamAttempt::count();
Illuminate\Support\Facades\DB::table('typeratings')->where('id',1)->update(['active'=>0]);
try{$award->record($exam,$host,$result);throw new LogicException('Disabled rating accepted');}catch(Symfony\Component\HttpKernel\Exception\HttpException $expected){}
verify(Modules\OpenSimAcademy\Models\ExamAttempt::count()===$before,'Failed award rolls back attempt');
$exam->update(['is_active'=>false]);
verify($controller->take($request,$exam)->getStatusCode()===404,'Inactive exam unavailable');

Illuminate\Support\Facades\DB::table('pireps')->insert(['id'=>'fixture-report','user_id'=>1,'state'=>App\Models\Enums\PirepState::ACCEPTED,'flight_number'=>'123','dpt_airport_id'=>'EGLL','arr_airport_id'=>'LFPG','landing_rate'=>-180]);
Illuminate\Support\Facades\Schema::create('pirep_fares',function ($t) {
    $t->string('pirep_id'); $t->integer('type'); $t->integer('count');
});
$report=App\Models\Pirep::findOrFail('fixture-report');
$cabin=Modules\OpenSimCabin\Services\PaxExperienceService::class;
$review=$cabin::getOrCreateReviewForPirep($report);
verify($cabin::getOrCreateReviewForPirep($report)->id===$review->id,'Cabin retries reuse the source review');
verify($review->pax_count===null && $review->cargo_weight===null,'Missing load is not invented');
Illuminate\Support\Facades\Auth::setUser($guest);
try{(new Modules\OpenSimCabin\Http\Controllers\PaxExperienceController)->apiFlight($report->id);throw new LogicException('Other pilot report disclosed');}catch(Symfony\Component\HttpKernel\Exception\HttpException $expected){verify($expected->getStatusCode()===403,'Other pilot report denied');}

// Also exercise the optional logbook without a points provider.
$registryClass=Modules\OpenSimCore\Services\CapabilityRegistry::class;
$allCapabilities=app($registryClass);
$app->instance($registryClass,new $registryClass);
require __DIR__.'/pilot-history.php';
$app->instance($registryClass,$allCapabilities);
require __DIR__.'/fleet-dispatch.php';
require __DIR__.'/ground-load.php';
require __DIR__.'/operations.php';
require __DIR__.'/travel.php';
require __DIR__.'/suite.php';
require __DIR__.'/system.php';
require __DIR__.'/themes.php';

$compiler=$app['blade.compiler'];$views=0;
foreach(glob(__DIR__.'/../modules/*/Resources/views') as $directory) {
    foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory,FilesystemIterator::SKIP_DOTS)) as $file) {
        if(!str_ends_with($file,'.blade.php')) continue;
        $source=file_get_contents($file);
        verify(!preg_match('/layouts\.JetsGo|theme_helpers|jetsgo-[^\s]+\.(css|js)/',$source),'Theme dependency: '.$file);
        if (str_contains($source,"@extends('admin.app')")) {
            verify($file->getFilename()==='admin-layout.blade.php','Admin view bypasses shared layout: '.$file);
        }
        token_get_all($compiler->compileString($source), TOKEN_PARSE);$views++;
    }
}
echo "PASS stock provider boot without DDL, repeatable migrations, route guards, legacy conflict, crew lifecycle/ownership, exam visibility, award rollback, cabin idempotency/privacy and {$views} Blade templates. HTTP/MySQL acceptance remains separate.\n";
