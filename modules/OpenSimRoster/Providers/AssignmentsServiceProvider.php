<?php
namespace Modules\OpenSimRoster\Providers;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\{Route,Event};
use Modules\OpenSimRoster\Http\Controllers\AssignmentController as C;
use Modules\OpenSimRoster\Services\AssignmentService;
class AssignmentsServiceProvider extends ServiceProvider
{
 public function boot():void {
        app(\Modules\OpenSimCore\Services\FeatureActivation::class)->assertNoLegacyModule('JetsGoAssignments');
        app(\Modules\OpenSimCore\Services\CapabilityRegistry::class)->register('pilot.assignments', 'OpenSimRoster', app(\Modules\OpenSimRoster\Services\AssignmentService::class));
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');

  $this->loadViewsFrom(__DIR__.'/../Resources/views','opensimroster');
  Route::middleware(['web','auth'])->prefix('assignments')->name('opensimroster.')->group(function(){
   Route::get('/',[C::class,'index'])->name('index');
   Route::post('/generate',[C::class,'generate'])->middleware('throttle:3,1,assignment-generation:')->name('generate');
  });
  Route::middleware(['web','auth','role:admin'])->prefix('admin/opensim-assignments')->name('opensimroster.admin.')->group(function(){Route::get('/',[C::class,'admin'])->name('index');Route::post('/install',[C::class,'install'])->name('install');Route::post('/import',[C::class,'import'])->name('import');Route::post('/generate',[C::class,'adminGenerate'])->middleware('throttle:10,1')->name('generate');Route::post('/settings',[C::class,'settings'])->name('settings');Route::post('/{id}/cancel',[C::class,'cancel'])->whereNumber('id')->name('cancel');});
  Event::listen(\App\Events\PirepAccepted::class,[AssignmentService::class,'accepted']);Event::listen(\App\Events\PirepRejected::class,[AssignmentService::class,'rejected']);Event::listen(\App\Events\CronHourly::class,[AssignmentService::class,'hourly']);
  app(\App\Services\ModuleService::class)->addFrontendLink('My assignments','/assignments','bi bi-calendar');
  app(\App\Services\ModuleService::class)->addAdminLink('Flight assignments','/admin/opensim-assignments','pe-7s-note2');
 }
}
