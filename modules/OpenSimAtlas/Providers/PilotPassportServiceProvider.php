<?php
namespace Modules\OpenSimAtlas\Providers;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use App\Services\ModuleService;
use Modules\OpenSimCore\Services\{FeatureActivation,CapabilityRegistry};
use Modules\OpenSimAtlas\Services\PassportService;
class PilotPassportServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        app(FeatureActivation::class)->assertNoLegacyModule('PilotPassport');
        $this->loadViewsFrom(__DIR__.'/../Resources/views','pilotpassport');
        Route::middleware(['web','auth'])->name('pilotpassport.')->namespace('Modules\OpenSimAtlas\Http\Controllers')->group(__DIR__.'/../Http/Routes/web.php');
        app(ModuleService::class)->addFrontendLink('Pilot Passport', '/passport', 'bi bi-globe');
        app(CapabilityRegistry::class)->register('pilot.passport', 'OpenSimAtlas', app(PassportService::class));
    }
}
