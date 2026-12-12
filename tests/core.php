<?php
$stock = $argv[1] ?? throw new RuntimeException('Pass stock phpVMS root');
require $stock.'/vendor/autoload.php';
spl_autoload_register(function($class){$prefix='Modules\\OpenSimCore\\';if(str_starts_with($class,$prefix)){require __DIR__.'/../modules/OpenSimCore/'.str_replace('\\','/',substr($class,strlen($prefix))).'.php';}});
function check($ok,$label){if(!$ok)throw new RuntimeException($label);}
$app=new Illuminate\Foundation\Application($stock);
Illuminate\Container\Container::setInstance($app);
Illuminate\Support\Facades\Facade::setFacadeApplication($app);
$app->register(Illuminate\Events\EventServiceProvider::class);
$app->register(Illuminate\Routing\RoutingServiceProvider::class);
$app->register(Modules\OpenSimCore\Providers\OpenSimCoreServiceProvider::class);
$app->boot();
$routes=$app['router']->getRoutes();
$route=collect($routes)->first(fn($r)=>$r->getName()==='opensim.admin.index');
check($route && $route->uri()==='admin/opensim','Route registered on stock Laravel');
check($route->gatherMiddleware()===['web','auth','role:admin'],'Admin protected');
$guide=collect($routes)->first(fn($r)=>$r->getName()==='opensim.admin.setup');
check($guide && $guide->gatherMiddleware()===['web','auth','role:admin'],'Setup requires an administrator');
$pilotRoute=collect($routes)->first(fn($r)=>$r->getName()==='opensim.pilot');
check($pilotRoute && $pilotRoute->gatherMiddleware()===['web','auth'],'Single authenticated pilot menu');
$registry=$app->make(Modules\OpenSimCore\Services\CapabilityRegistry::class);
check($registry->resolve('points')===null,'Missing capability remains missing');
$service=new stdClass;$registry->register('test','test-module',$service);
check($registry->resolve('test')===$service,'Registered capability resolves');
try{$registry->register('test','other',new stdClass);throw new RuntimeException('Duplicate accepted');}catch(LogicException $expected){}
$airports=$app->make(Modules\OpenSimCore\Contracts\AirportReference::class);
check($airports->capabilities()['procedures']===false,'No implicit AIRAC provider');
check($airports->airport('../invalid')===null,'Invalid airport rejected without DB');
$calendar=new Modules\OpenSimCore\Services\OperatingCalendar;
check($calendar->day('2026-12-11T23:30:00-03:00')->format('Y-m-d')==='2026-12-12','UTC calendar');
$health = new Modules\OpenSimCore\Services\DependencyHealth;
$enabled = new class { public function isEnabled(){return true;} };
$disabled = new class { public function isEnabled(){return false;} };
$catalogue = ['modules'=>[
    ['legacy_id'=>'Present','stage'=>'migration-required','legacy_dependencies'=>['required'=>['Absent','Disabled']]],
    ['legacy_id'=>'Absent','stage'=>'migration-required'],
]];
$inventory=['Present'=>$enabled,'Disabled'=>$disabled];
$rows=$health->inspect($catalogue,fn($name)=>$inventory[$name]??null);
check($rows[0]['installed'] && $rows[0]['enabled'],'Detect enabled module');
check($rows[0]['missing_dependencies']===['Absent','Disabled'],'Missing and disabled dependencies block integration');
check($rows[0]['stage']==='migration-required','Installation never implies portability');
check(!$rows[1]['installed'] && !$rows[1]['enabled'],'Absent module remains absent');
$compiler=new Illuminate\View\Compilers\BladeCompiler(new Illuminate\Filesystem\Filesystem,sys_get_temp_dir());
token_get_all($compiler->compileString(file_get_contents(__DIR__.'/../modules/OpenSimCore/Resources/views/index.blade.php')),TOKEN_PARSE);
echo "PASS stock 7.0.13 provider boot, admin middleware, capability conflicts, absent navigation and UTC calendar; Blade syntax. No database or end-to-end feature acceptance claimed.\n";
