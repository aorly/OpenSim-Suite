<?php
namespace Modules\OpenSimDeadhead\Providers;
use Illuminate\Support\Facades\{Route,Event};
use Illuminate\Support\ServiceProvider;
use Modules\OpenSimDeadhead\Http\Controllers\JumpseatController;
use Modules\OpenSimDeadhead\Services\JumpseatService;
class JumpseatServiceProvider extends ServiceProvider
{
    public function boot():void
    {
        app(\Modules\OpenSimCore\Services\FeatureActivation::class)->assertNoLegacyModule('JetsGoJumpseat');
        app(\Modules\OpenSimCore\Services\CapabilityRegistry::class)->register('travel.pilot', 'OpenSimDeadhead', app(\Modules\OpenSimDeadhead\Services\JumpseatService::class));
        app(\App\Services\ModuleService::class)->addFrontendLink('Jumpseat','/jumpseat','bi bi-airplane');

        $this->loadViewsFrom(__DIR__.'/../Resources/views','opensimdeadhead');$this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        Route::middleware(['web','auth'])->prefix('jumpseat')->name('opensimdeadhead.')->group(function(){
            Route::get('/',[JumpseatController::class,'index'])->name('index');
            Route::get('/airports',[JumpseatController::class,'airports'])->middleware('throttle:60,1')->name('airports');
            Route::post('/quotes',[JumpseatController::class,'quote'])->middleware('throttle:12,1')->name('quote');
            Route::get('/quotes/{quote}',[JumpseatController::class,'review'])->whereUuid('quote')->name('review');
            Route::post('/quotes/{quote}/confirm',[JumpseatController::class,'confirm'])->whereUuid('quote')->middleware('throttle:6,1')->name('confirm');
        });
        Route::middleware(['web','auth','role:admin'])->prefix('admin/opensim-jumpseat')->name('opensimdeadhead.admin.')->group(function(){
            Route::get('/',[JumpseatController::class,'admin'])->name('index');Route::post('/install',[JumpseatController::class,'install'])->name('install');Route::post('/settings',[JumpseatController::class,'settings'])->name('settings');Route::post('/retry-points',[JumpseatController::class,'retry'])->middleware('throttle:6,1')->name('retry');
        });
        Event::listen(\App\Events\CronHourly::class,[JumpseatService::class,'retryPoints']);
        app(\App\Services\ModuleService::class)->addAdminLink('JumpSeat Travel','/admin/opensim-jumpseat','pe-7s-ticket');
    }
}
