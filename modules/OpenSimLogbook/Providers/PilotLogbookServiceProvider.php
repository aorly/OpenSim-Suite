<?php
namespace Modules\OpenSimLogbook\Providers;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use App\Services\ModuleService;
use Modules\OpenSimCore\Services\{FeatureActivation,CapabilityRegistry};
use Modules\OpenSimLogbook\Services\PilotLogbookService;
class PilotLogbookServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/config.php', 'pilotlogbook');
    }

    public function boot(): void
    {
        app(FeatureActivation::class)->assertNoLegacyModule('PilotLogbook');
        $this->loadViewsFrom(__DIR__.'/../Resources/views','pilotlogbook');
        Route::middleware(['web','auth'])->name('pilotlogbook.')->namespace('Modules\OpenSimLogbook\Http\Controllers')->group(__DIR__.'/../Http/Routes/web.php');
        app(ModuleService::class)->addFrontendLink('Pilot Logbook', '/logbook', 'bi bi-journal');
        app(CapabilityRegistry::class)->register('pilot.logbook', 'OpenSimLogbook', app(PilotLogbookService::class));
    }
}
