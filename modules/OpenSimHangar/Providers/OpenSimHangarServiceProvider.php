<?php

namespace Modules\OpenSimHangar\Providers;

use App\Services\ModuleService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class OpenSimHangarServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        app(\Modules\OpenSimCore\Services\FeatureActivation::class)->assertNoLegacyModule('JetsGoFleet');
        app(\Modules\OpenSimCore\Services\CapabilityRegistry::class)->register('fleet.registry', 'OpenSimHangar', app(\Modules\OpenSimHangar\Services\FleetRegistryService::class));
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');

        Route::group([
            'as' => 'opensimhangar.admin.',
            'prefix' => 'admin/opensim-fleet',
            'middleware' => ['web', 'auth', 'role:admin'],
            'namespace' => 'Modules\OpenSimHangar\Http\Controllers\Admin',
        ], function () {
            $this->loadRoutesFrom(__DIR__.'/../Http/Routes/admin.php');
        });
        if (!$this->app->routesAreCached()) {
            Route::get('opensim/fleet', [\Modules\OpenSimHangar\Http\Controllers\PilotFleetController::class,'index'])
                ->middleware(['web','auth'])->name('opensimhangar.index');
        }
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'opensimhangar');
        app(ModuleService::class)->addAdminLink('Fleet Registry', '/admin/opensim-fleet', 'pe-7s-plane');
    }
}
