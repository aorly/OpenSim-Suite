<?php
namespace Modules\OpenSimCabin\Providers;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use App\Services\ModuleService;
use Modules\OpenSimCore\Services\{FeatureActivation,CapabilityRegistry};
class PaxExperienceServiceProvider extends ServiceProvider
{
    public function register(): void {
        $this->mergeConfigFrom(__DIR__.'/../Config/config.php', 'paxexperience');
    }
    public function boot(): void {
        app(FeatureActivation::class)->assertNoLegacyModule('PaxExperience');
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'paxexperience');
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        Route::middleware(['web','auth'])->name('paxexperience.')->namespace('Modules\OpenSimCabin\Http\Controllers')->group(__DIR__.'/../Http/Routes/web.php');
        app(ModuleService::class)->addFrontendLink('Cabin experience', '/pax-experience', 'bi bi-airplane');
        app(CapabilityRegistry::class)->register('cabin.reviews', 'OpenSimCabin', app(\Modules\OpenSimCabin\Services\PaxExperienceService::class));
    }
}
