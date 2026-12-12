<?php
namespace Modules\OpenSimCore\Providers;

use App\Services\ModuleService;
use Illuminate\Console\Events\{CommandStarting,CommandFinished,ScheduledTaskStarting,ScheduledTaskFinished,ScheduledTaskFailed,ScheduledTaskSkipped};
use Illuminate\Console\Scheduling\Schedule;
use Modules\OpenSimCore\Services\CronMonitor;
use Modules\OpenSimCore\Console\SuiteUpdates;
use Modules\OpenSimCore\Http\Controllers\SystemController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\OpenSimCore\Contracts\AirportReference;
use Modules\OpenSimCore\Services\CapabilityRegistry;
use Modules\OpenSimCore\Services\HostAirportReference;
use Modules\OpenSimCore\Http\Controllers\SuiteController;

class OpenSimCoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CapabilityRegistry::class);
        $this->app->bind(AirportReference::class, HostAirportReference::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([SuiteUpdates::class,\Modules\OpenSimCore\Console\SuiteSetup::class]);
            $this->callAfterResolving(Schedule::class, static function (Schedule $schedule) {
                $schedule->command('opensim:updates')->hourlyAt(17);
            });
            $events = $this->app['events'];
            foreach ([CommandStarting::class,CommandFinished::class] as $event) {
                $events->listen($event, static function ($run) {
                    $monitor = app(CronMonitor::class);
                    if (!isset($monitor->commands()[$run->command])) return;
                    $state = $run instanceof CommandStarting ? 'started' : ($run->exitCode === 0 ? 'success' : 'failure');
                    $monitor->record($run->command, $state, $state === 'failure' ? 'Exit code '.$run->exitCode : '');
                });
            }
            foreach ([ScheduledTaskStarting::class,ScheduledTaskFinished::class,ScheduledTaskFailed::class,ScheduledTaskSkipped::class] as $event) {
                $events->listen($event, static function ($run) {
                    $monitor = app(CronMonitor::class);
                    foreach ($monitor->commands() as $key=>$job) {
                        if (in_array($key, preg_split('/\s+/',(string)$run->task->command),true)) {
                            // A child process may exit before its own command listeners boot.
                            if ($run instanceof ScheduledTaskFinished) {
                                $code = $run->task->exitCode;
                                if ($code === null) $monitor->record($key,'skipped');
                                elseif ($code !== 0) $monitor->record($key,'failure','Exit code '.$code);
                            } elseif ($run instanceof ScheduledTaskStarting) {
                                $monitor->record($key,'started');
                            } else {
                                $monitor->record($key, $run instanceof ScheduledTaskFailed ? 'failure' : 'skipped');
                            }
                        }
                    }
                });
            }
        }
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'opensimcore');
        Route::middleware(['web', 'auth', 'role:admin'])->prefix('admin/opensim')
            ->group(function () {
                Route::get('/setup',[SystemController::class,'setup'])->name('opensim.admin.setup');
                Route::get('/crons', [SystemController::class, 'crons'])->name('opensim.admin.crons');
                Route::get('/updates', [SystemController::class, 'releases'])->name('opensim.admin.updates');
                Route::post('/updates', [SystemController::class, 'save'])->middleware('throttle:6,1')->name('opensim.admin.save');
                Route::get('/', [SuiteController::class, 'index'])->name('opensim.admin.index');
            });
        Route::get('/opensim', [SuiteController::class, 'pilot'])
            ->middleware(['web','auth'])->name('opensim.pilot');
        app(ModuleService::class)->addFrontendLink('OpenSim', '/opensim', 'bi bi-grid', true);
        app(ModuleService::class)->addAdminLink('OpenSim Suite', '/admin/opensim', 'pe-7s-box2');
    }
}
