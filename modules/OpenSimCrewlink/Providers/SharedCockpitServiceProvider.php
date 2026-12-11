<?php
namespace Modules\OpenSimCrewlink\Providers;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use App\Services\ModuleService;
use Modules\OpenSimCore\Services\{FeatureActivation,CapabilityRegistry};
class SharedCockpitServiceProvider extends ServiceProvider
{
    public function register(): void {
        $this->mergeConfigFrom(__DIR__.'/../Config/config.php', 'sharedcockpit');
    }
    public function boot(): void {
        app(FeatureActivation::class)->assertNoLegacyModule('SharedCockpit');
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'sharedcockpit');
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        Route::middleware(['web','auth'])->name('sharedcockpit.')->namespace('Modules\OpenSimCrewlink\Http\Controllers')->group(__DIR__.'/../Http/Routes/web.php');
        app(ModuleService::class)->addFrontendLink('Shared Cockpit', '/shared-cockpit', 'bi bi-airplane');
        Route::middleware(['web','auth','role:admin'])->prefix('admin/shared-cockpit')->name('sharedcockpit.admin.')->namespace('Modules\OpenSimCrewlink\Http\Controllers\Admin')->group(__DIR__.'/../Http/Routes/admin.php');
        app(ModuleService::class)->addAdminLink('Shared Cockpit', '/admin/shared-cockpit', 'bi bi-journal');
        app(CapabilityRegistry::class)->register('crew.pairing', 'OpenSimCrewlink', app(\Modules\OpenSimCrewlink\Services\SharedCockpitService::class));
    }
}
