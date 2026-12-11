<?php
namespace Modules\OpenSimLoadsheet\Providers;

use App\Services\ModuleService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\OpenSimCore\Services\{CapabilityRegistry, FeatureActivation};
use Modules\OpenSimLoadsheet\Http\Controllers\LoadsheetController as Controller;
use Modules\OpenSimLoadsheet\Services\LoadService;

class LoadsheetServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        app(FeatureActivation::class)->assertNoLegacyModule('CargoLoad');
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'opensimloadsheet');
        Route::middleware(['web','auth'])->group(function () {
            Route::get('/cargo-planner', [Controller::class,'index'])->name('loadsheet.index');
            Route::post('/cargo-planner', [Controller::class,'store'])->name('loadsheet.store');
        });
        app(ModuleService::class)->addFrontendLink('Cargo planner', '/cargo-planner', 'bi bi-airplane');
        app(CapabilityRegistry::class)->register('dispatch.loadsheet', 'OpenSimLoadsheet', app(LoadService::class));
    }
}
