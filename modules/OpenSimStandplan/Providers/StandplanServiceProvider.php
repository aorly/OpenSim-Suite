<?php
namespace Modules\OpenSimStandplan\Providers;

use App\Services\ModuleService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\OpenSimCore\Services\{CapabilityRegistry, FeatureActivation};
use Modules\OpenSimStandplan\Http\Controllers\StandplanController as Controller;
use Modules\OpenSimStandplan\Services\GateService;

class StandplanServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        app(FeatureActivation::class)->assertNoLegacyModule('GateAssignment');
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'opensimstandplan');
        Route::middleware(['web','auth'])->group(function () {
            Route::get('/gates', [Controller::class,'index'])->name('standplan.index');
            Route::post('/gates', [Controller::class,'store'])->name('standplan.store');
        });
        app(ModuleService::class)->addFrontendLink('Gate assignments', '/gates', 'bi bi-airplane');
        Route::middleware(['web','auth','role:admin'])->group(function () {
            Route::get('/admin/gates', [Controller::class,'manage'])->name('standplan.manage');
            Route::post('/admin/gates', [Controller::class,'configure'])->name('standplan.configure');
        });
        app(ModuleService::class)->addAdminLink('Gate assignments', '/admin/gates', 'bi bi-building');
        app(CapabilityRegistry::class)->register('ground.gates', 'OpenSimStandplan', app(GateService::class));
    }
}
