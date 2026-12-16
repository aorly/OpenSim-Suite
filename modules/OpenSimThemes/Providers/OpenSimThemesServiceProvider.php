<?php
namespace Modules\OpenSimThemes\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\OpenSimCore\Services\CapabilityRegistry;
use Modules\OpenSimThemes\Http\Controllers\ThemeController;
use Modules\OpenSimThemes\Services\Library;
use Modules\OpenSimThemes\Http\Controllers\PilotLifeController;

class OpenSimThemesServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // A ZIP install can arrive after phpVMS has cached its list of themes.
        // Restore inheritance in memory without rewriting the host's cache.
        $this->app->booted(function () {
            if (!$this->app->bound('igaster.themes')) return;
            $themes = $this->app->make('igaster.themes');
            if ($themes->exists('horizon') || !$themes->exists('seven')) return;
            $path = $themes->themes_path('horizon');
            if (!is_file($path.'/app.blade.php') || !is_readable($path.'/theme.json')) return;
            $manifest = json_decode(file_get_contents($path.'/theme.json'), true);
            if (($manifest['name'] ?? null) === 'horizon' && ($manifest['extends'] ?? null) === 'seven') {
                new \Igaster\LaravelTheme\Theme('horizon', null, null, $themes->find('seven'));
            }
        });
        $this->app->singleton('horizon.styles',Library::class);
        app(CapabilityRegistry::class)->register('pilot.themes','OpenSimThemes',app(Library::class));
        $this->loadViewsFrom(__DIR__.'/../Resources/views','opensimthemes');
        $this->app->singleton('horizon.desk',\Modules\OpenSimThemes\Services\FlightDesk::class);
        $this->app->singleton('horizon.navigation',\Modules\OpenSimThemes\Services\Navigation::class);
        $this->loadViewsFrom(__DIR__.'/../Resources/themes/horizon','horizontemplates');
        $this->app['view']->composer('opensimthemes::navigation',\App\Http\Composers\PageLinksComposer::class);
        if (!$this->app->routesAreCached()) {
            Route::middleware(['web','auth'])->prefix('opensim')->group(function () {
                Route::get('career',[PilotLifeController::class,'career'])->name('opensimthemes.career');
                Route::get('statistics',[PilotLifeController::class,'statistics'])->name('opensimthemes.statistics');
            });
        }
        Route::middleware(['web','auth','role:admin'])->prefix('admin/opensim/themes')->group(function () {
            Route::get('/',[ThemeController::class,'index'])->name('opensimthemes.admin.index');
            Route::post('/',[ThemeController::class,'save'])->middleware('throttle:20,1')->name('opensimthemes.admin.save');
            Route::get('/dashboard',[ThemeController::class,'dashboard'])->name('opensimthemes.admin.dashboard');
            Route::post('/dashboard',[ThemeController::class,'saveDashboard'])->middleware('throttle:30,1')->name('opensimthemes.admin.dashboard.save');
            Route::get('/navigation',[ThemeController::class,'navigation'])->name('opensimthemes.admin.navigation');
            Route::post('/navigation',[ThemeController::class,'saveNavigation'])->middleware('throttle:20,1')->name('opensimthemes.admin.navigation.save');
            Route::get('/export',[ThemeController::class,'export'])->name('opensimthemes.admin.export');
        });
        app(\App\Services\ModuleService::class)->addAdminLink('Dashboard editor','/admin/opensim/themes/dashboard','pe-7s-display2');
        app(\App\Services\ModuleService::class)->addAdminLink('Pilot themes','/admin/opensim/themes','pe-7s-paint');
    }
}
