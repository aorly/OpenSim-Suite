<?php

namespace Modules\OpenSimAcars\Providers;

use App\Services\ModuleService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\OpenSimAcars\Http\Controllers\Admin\AcarsAdminController;
use Modules\OpenSimAcars\Http\Controllers\Api\BootstrapController;
use Modules\OpenSimAcars\Http\Controllers\Api\BookingController;
use Modules\OpenSimAcars\Http\Controllers\Api\DispatchController;
use Modules\OpenSimAcars\Http\Controllers\Api\FlightController;
use Modules\OpenSimAcars\Http\Controllers\Api\SceneryController;
use Modules\OpenSimAcars\Http\Controllers\Web\AcarsDebriefController;
use Modules\OpenSimAcars\Http\Controllers\Web\AcarsNavigraphController;
use Modules\OpenSimAcars\Http\Controllers\Web\AcarsProfileController;
use Modules\OpenSimAcars\Http\Middleware\AcarsCorsMiddleware;
use Modules\OpenSimAcars\Http\Middleware\AcarsMaintenanceMiddleware;
use Modules\OpenSimAcars\Http\Middleware\AcarsDiagnosticsMiddleware;

class OpenSimAcarsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/config.php', 'opensimacars');
    }

    /** Mount inside an authenticated ACARS API group during a phased upgrade. */
    public static function bookingRoutes(): void
    {
        Route::get('/booking/options', [BookingController::class, 'options'])->name('booking.options');
        Route::get('/booking/airports', [BookingController::class, 'airports'])->name('booking.airports');
        Route::post('/booking/reserve', [BookingController::class, 'reserve'])->name('booking.reserve');
        Route::post('/booking/join', [BookingController::class, 'join'])->name('booking.join');
        Route::post('/booking/quote', [BookingController::class, 'quote'])->name('booking.quote');
        Route::post('/booking/confirm', [BookingController::class, 'confirm'])->name('booking.confirm');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'opensimacars');
        app(\Modules\OpenSimCore\Services\FeatureActivation::class)->assertNoLegacyModule('JetsGoAcars');
        app(\Modules\OpenSimCore\Services\CapabilityRegistry::class)->register('flight.telemetry', 'OpenSimAcars', app(\Modules\OpenSimAcars\Services\AcarsRuleService::class));
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');

        $prefix = trim((string) config('opensimacars.api_prefix', 'api/v1/acars'), '/');

        Route::middleware([AcarsCorsMiddleware::class, 'api', 'api.auth', AcarsMaintenanceMiddleware::class, AcarsDiagnosticsMiddleware::class])
            ->prefix($prefix)
            ->name('opensimacars.api.')
            ->group(function () {
                Route::get('/bootstrap', [BootstrapController::class, 'bootstrap'])->name('bootstrap');
                Route::get('/rules', [BootstrapController::class, 'rules'])->name('rules');
                Route::get('/airac/manifest', [BootstrapController::class, 'airacManifest'])->name('airac.manifest');
                Route::get('/airac/pack', [BootstrapController::class, 'airacPack'])->name('airac.pack');
                Route::get('/dispatch/active', [DispatchController::class, 'active'])->name('dispatch.active');
                self::bookingRoutes();
                Route::get('/stand', [SceneryController::class, 'nearestStand'])->name('stand.nearest');
                Route::get('/pilot/scenery', [SceneryController::class, 'list'])->name('pilot.scenery.list');
                Route::post('/pilot/scenery', [SceneryController::class, 'sync'])->name('pilot.scenery');

                Route::post('/flights/start', [FlightController::class, 'start'])->name('flights.start');
                Route::post('/flights/{pirep_id}/position', [FlightController::class, 'position'])->name('flights.position');
                Route::post('/flights/{pirep_id}/finish', [FlightController::class, 'finish'])->name('flights.finish');
                Route::post('/flights/{pirep_id}/cancel', [FlightController::class, 'cancel'])->name('flights.cancel');
            });

        Route::middleware(['web', 'auth', AcarsMaintenanceMiddleware::class])
            ->prefix('acars')
            ->name('opensimacars.')
            ->group(function () {
                Route::get('/download', [AcarsProfileController::class, 'download'])->name('download');
                Route::get('/debrief/{pirep_id}', [AcarsDebriefController::class, 'show'])->name('debrief.show');
                Route::get('/profile/scenery/data', [AcarsProfileController::class, 'sceneryData'])->name('profile.scenery.data');
                Route::get('/profile/scenery', [AcarsProfileController::class, 'scenery'])->name('profile.scenery');
                Route::get('/navigraph', [AcarsNavigraphController::class, 'index'])->name('navigraph.index');
                Route::get('/navigraph/connect', [AcarsNavigraphController::class, 'connect'])->name('navigraph.connect');
                Route::get('/navigraph/callback', [AcarsNavigraphController::class, 'callback'])->name('navigraph.callback');
                Route::post('/navigraph/disconnect', [AcarsNavigraphController::class, 'disconnect'])->name('navigraph.disconnect');
            });

        Route::middleware(['web', 'auth', 'role:admin', AcarsMaintenanceMiddleware::class])
            ->prefix('admin/opensim-acars')
            ->name('opensimacars.admin.')
            ->group(function () {
                Route::get('/', [AcarsAdminController::class, 'index'])->name('index');
                Route::post('/install', [AcarsAdminController::class, 'install'])->name('install');
                Route::get('/rules/export', [AcarsAdminController::class, 'exportRules'])->name('rules.export');
                Route::post('/briefings/reconcile', [AcarsAdminController::class, 'reconcileBriefings'])->name('briefings.reconcile');
                Route::post('/rules/seed', [AcarsAdminController::class, 'seedDefaults'])->name('rules.seed');
                Route::post('/rules', [AcarsAdminController::class, 'storeRule'])->name('rules.store');
                Route::post('/rules/{rule}/toggle', [AcarsAdminController::class, 'toggleRule'])->name('rules.toggle');
                Route::delete('/rules/{rule}', [AcarsAdminController::class, 'deleteRule'])->name('rules.delete');
                Route::post('/branding', [AcarsAdminController::class, 'saveBranding'])->name('branding.save');
                Route::post('/discord', [AcarsAdminController::class, 'saveDiscord'])->name('discord.save');
            });

        app(ModuleService::class)->addFrontendLink('My scenery', '/acars/profile/scenery', 'bi bi-map', true);
        app(ModuleService::class)->addAdminLink('OpenSim ACARS', '/admin/opensim-acars', 'pe-7s-radio');
    }
}
