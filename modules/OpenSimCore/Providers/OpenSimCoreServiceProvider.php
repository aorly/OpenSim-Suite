<?php
namespace Modules\OpenSimCore\Providers;

use App\Services\ModuleService;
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
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'opensimcore');
        Route::middleware(['web', 'auth', 'role:admin'])->prefix('admin/opensim')
            ->group(function () {
                Route::get('/', [SuiteController::class, 'index'])->name('opensim.admin.index');
            });
        Route::get('/opensim', [SuiteController::class, 'pilot'])
            ->middleware(['web','auth'])->name('opensim.pilot');
        app(ModuleService::class)->addFrontendLink('OpenSim', '/opensim', 'bi bi-grid', true);
        app(ModuleService::class)->addAdminLink('OpenSim Suite', '/admin/opensim', 'pe-7s-box2');
    }
}
