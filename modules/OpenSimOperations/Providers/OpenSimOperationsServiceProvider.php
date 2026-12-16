<?php
namespace Modules\OpenSimOperations\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\{Route,Event};
use Modules\OpenSimOperations\Http\Controllers\BoardController;
use Modules\OpenSimOperations\Services\PilotPointsService;

class OpenSimOperationsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (!$this->app->bound('opensim.operations.delegated')) {
            app(\Modules\OpenSimCore\Services\FeatureActivation::class)->assertNoLegacyModule('JetsGoTheme');
        }
        if ($this->app->runningInConsole()) {
            $this->commands([\Modules\OpenSimOperations\Console\MaintenanceSweep::class]);
        }
        Route::middleware(['web','auth','role:admin'])->prefix('admin/opensim-operations')
            ->name('opensimoperations.admin.')->namespace('Modules\OpenSimOperations\Http\Controllers\Admin')
            ->group(__DIR__.'/../Http/Routes/management.php');
        app(\Modules\OpenSimCore\Services\CapabilityRegistry::class)->register('pilot.points', 'OpenSimOperations', app(PilotPointsService::class));
        app(\Modules\OpenSimCore\Services\CapabilityRegistry::class)->register('points.recovery', 'OpenSimOperations', app(\Modules\OpenSimOperations\Services\PointsRecoveryService::class));
        $registry = app(\Modules\OpenSimCore\Services\CapabilityRegistry::class);
        $registry->register('points.history', 'OpenSimOperations', $registry->resolve('pilot.points'));
        $registry->register('points.travel', 'OpenSimOperations', app(\Modules\OpenSimOperations\Services\TravelPoints::class));
        Route::middleware(['web','auth'])->prefix('operations')
            ->namespace('Modules\OpenSimOperations\Http\Controllers')->group(__DIR__.'/../Http/Routes/pilot.php');
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        $this->loadViewsFrom(__DIR__.'/../Resources/views','opensimoperations');
        Route::middleware(['web','auth'])->prefix('operations')->name('opensimoperations.')->group(function () {
            Route::get('/',[BoardController::class,'index'])->name('index');
            Route::post('/submit',[BoardController::class,'submit'])->middleware('throttle:20,1')->name('submit');
        });
        Route::middleware(['web','auth','role:admin'])->prefix('admin/opensim-operations')->name('opensimoperations.admin.')->group(function () {
            Route::get('/',[BoardController::class,'admin'])->name('index');
            foreach (['start', 'resolve', 'policy', 'review', 'retry', 'rates'] as $action) {
                Route::post('/'.$action,[BoardController::class,$action])->name($action);
            }
        });
        app(\App\Services\ModuleService::class)->addAdminLink('Fleet operations','/admin/opensim-operations','pe-7s-note2');
        Event::listen(\App\Events\PirepAccepted::class,[\Modules\OpenSimOperations\Services\PilotPointsService::class,'accepted']);
        Event::listen(\App\Events\PirepAccepted::class,[\Modules\OpenSimOperations\Services\MaintenanceAutomation::class,'accepted']);
        Event::listen(\App\Events\PirepRejected::class,[\Modules\OpenSimOperations\Services\PilotPointsService::class,'rejected']);
        Event::listen(\App\Events\CronHourly::class,[\Modules\OpenSimOperations\Services\PilotPointsService::class,'hourly']);
        Event::listen(\App\Events\CronHourly::class,[\Modules\OpenSimOperations\Services\MaintenanceAutomation::class,'hourly']);
    }
}
