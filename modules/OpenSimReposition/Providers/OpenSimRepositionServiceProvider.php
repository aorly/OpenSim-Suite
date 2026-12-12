<?php

namespace Modules\OpenSimReposition\Providers;

use App\Events\CronHourly;
use App\Services\ModuleService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\OpenSimReposition\Http\Controllers\AircraftTransferController;
use Modules\OpenSimReposition\Http\Controllers\TransferAdminController;
use Modules\OpenSimReposition\Services\AircraftTransferService;

class OpenSimRepositionServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        app(\Modules\OpenSimCore\Services\FeatureActivation::class)->assertNoLegacyModule('JetsGoTransfers');
        app(\Modules\OpenSimCore\Services\CapabilityRegistry::class)->register('travel.aircraft', 'OpenSimReposition', app(\Modules\OpenSimReposition\Services\AircraftTransferService::class));
        app(\App\Services\ModuleService::class)->addFrontendLink('Aircraft transfers','/aircraft-transfers','bi bi-airplane');

        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'opensimreposition');
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        Route::middleware(['web', 'auth'])->prefix('aircraft-transfers')->name('opensimreposition.')->group(function () {
            Route::get('/', [AircraftTransferController::class, 'index'])->name('index');
            Route::post('/quotes', [AircraftTransferController::class, 'quote'])->middleware('throttle:12,1')->name('quote');
            Route::get('/quotes/{quote}', [AircraftTransferController::class, 'review'])->whereUuid('quote')->name('review');
            Route::post('/quotes/{quote}/confirm', [AircraftTransferController::class, 'confirm'])->whereUuid('quote')->middleware('throttle:6,1')->name('confirm');
        });
        Route::middleware(['web', 'auth', 'role:admin'])->prefix('admin/opensim-transfers')->name('opensimreposition.admin.')->group(function () {
            Route::get('/', [TransferAdminController::class, 'index'])->name('index');
            Route::post('/install', [TransferAdminController::class, 'install'])->name('install');
            Route::post('/settings', [TransferAdminController::class, 'settings'])->name('settings');
            Route::post('/retry-points', [TransferAdminController::class, 'retryPoints'])->name('retry-points');
        });
        Event::listen(CronHourly::class, [AircraftTransferService::class, 'retryPoints']);
        app(ModuleService::class)->addAdminLink('Aircraft Transfers', '/admin/opensim-transfers', 'pe-7s-plane');
    }
}
