<?php

namespace Modules\OpenSimCharter\Providers;

use App\Services\ModuleService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class OpenSimCharterServiceProvider extends ServiceProvider
{
    protected $moduleSvc;

    public function boot()
    {
        app(\Modules\OpenSimCore\Services\FeatureActivation::class)->assertNoLegacyModule('CharterBoard');
        app(\Modules\OpenSimCore\Services\CapabilityRegistry::class)->register('charter.missions', 'OpenSimCharter', app(\Modules\OpenSimCharter\Services\CharterManagementService::class));

        $this->moduleSvc = app(ModuleService::class);

        \Illuminate\Support\Facades\Event::listen(
            [\App\Events\PirepAccepted::class,\App\Events\PirepRejected::class],
            [\Modules\OpenSimCharter\Services\CharterBooking::class,'reconcile']
        );
        \Illuminate\Support\Facades\Event::listen(\App\Events\CronHourly::class, [\Modules\OpenSimCharter\Services\OpenSimCharterMaintenance::class, 'hourly']);
        $this->registerRoutes();
        $this->registerAdminRoutes();
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        $this->registerConfig();
        $this->registerViews();
        $this->registerLinks();
        \Illuminate\Support\Facades\View::composer('admin.airports.create',
            \Modules\OpenSimCharter\Services\AirportRunwayPanel::class.'@prefill');
        \Illuminate\Support\Facades\View::composer(['admin.airports.index','admin.airports.edit'],
            \Modules\OpenSimCharter\Services\AirportRunwayPanel::class);
    }

    public function register()
    {
        $this->app->scoped(\Modules\OpenSimCharter\Services\CharterRunwayService::class);
        $this->app->scoped(\Modules\OpenSimCharter\Services\CharterRangeService::class);
        $this->app->scoped(\Modules\OpenSimCharter\Services\CharterPolicyService::class);
    }

    protected function registerLinks()
    {
        if ($this->moduleSvc) {
            $this->moduleSvc->addAdminLink('Charter management','/admin/charters','pe-7s-note2');
        }
    }

    protected function registerRoutes()
    {
        Route::group([
            'as'         => 'opensimcharter.',
            'middleware' => ['web','auth'],
            'namespace'  => 'Modules\OpenSimCharter\Http\Controllers',
        ], function () {
            $this->loadRoutesFrom(__DIR__ . '/../Http/Routes/web.php');
        });
    }

    protected function registerAdminRoutes():void
    {
        $c=\Modules\OpenSimCharter\Http\Controllers\AdminCharterController::class;
        Route::middleware(['web','auth','role:admin'])->prefix('admin/charters')->name('opensimcharter.manage.')->group(function()use($c){
            Route::get('/runways',[$c,'runways'])->name('runways');
            Route::post('/runways/import',[$c,'importRunways'])->middleware('throttle:6,1')->name('runways.import');
            Route::post('/runways',[$c,'saveRunway'])->name('runways.save');
            Route::get('/',[$c,'index'])->name('index');Route::post('/install',[$c,'install'])->name('install');
            Route::get('/create',[$c,'create'])->name('create');Route::post('/missions',[$c,'store'])->name('store');
            Route::get('/missions/{id}',[$c,'edit'])->whereNumber('id')->name('edit');Route::post('/missions/{id}',[$c,'update'])->whereNumber('id')->name('update');Route::post('/missions/{id}/withdraw',[$c,'withdraw'])->whereNumber('id')->name('withdraw');
            Route::get('/generate',[$c,'generateForm'])->name('generate');Route::post('/generate',[$c,'generate'])->middleware('throttle:6,1')->name('generate.store');
            Route::get('/profiles',[$c,'profiles'])->name('profiles');Route::get('/profiles/{icao}',[$c,'profile'])->where('icao','[A-Z0-9]{3,4}')->name('profile');Route::post('/profiles/{icao}',[$c,'saveProfile'])->where('icao','[A-Z0-9]{3,4}')->name('profile.save');Route::post('/profiles/{icao}/reset',[$c,'resetProfile'])->where('icao','[A-Z0-9]{3,4}')->name('profile.reset');
            Route::get('/settings',[$c,'settings'])->name('settings');Route::post('/settings',[$c,'saveSettings'])->name('settings.save');Route::get('/history',[$c,'audit'])->name('audit');Route::post('/review',[$c,'review'])->name('review');
        });
    }

    protected function registerConfig()
    {
        $this->publishes([
            __DIR__ . '/../Config/config.php' => config_path('opensimcharter.php'),
        ], 'config');

        $this->mergeConfigFrom(
            __DIR__ . '/../Config/config.php',
            'opensimcharter'
        );
    }

    protected function registerViews()
    {
        $viewPath = resource_path('views/modules/opensimcharter');
        $sourcePath = __DIR__ . '/../Resources/views';

        $this->publishes([
            $sourcePath => $viewPath,
        ], 'views');

        $this->loadViewsFrom(array_merge(array_filter([$viewPath]), [$sourcePath]), 'opensimcharter');
    }

}
