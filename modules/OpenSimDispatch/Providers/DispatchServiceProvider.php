<?php
namespace Modules\OpenSimDispatch\Providers;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\OpenSimDispatch\Http\Controllers\DispatchController;
class DispatchServiceProvider extends ServiceProvider
{
    public function boot():void
    {
        app(\Modules\OpenSimCore\Services\FeatureActivation::class)->assertNoLegacyModule('JetsGoDispatch');
        app(\Modules\OpenSimCore\Services\CapabilityRegistry::class)->register('flight.dispatch', 'OpenSimDispatch', app(\Modules\OpenSimDispatch\Services\DispatchService::class));
        app(\Modules\OpenSimCore\Services\CapabilityRegistry::class)->register('flight.airports', 'OpenSimDispatch', app(\Modules\OpenSimDispatch\Services\DispatchAirports::class));
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');

        $this->loadViewsFrom(__DIR__.'/../Resources/views','opensimdispatch');
        Route::middleware(['web','auth'])->prefix('free-route')->name('opensimdispatch.')->group(function(){
            Route::get('/',[DispatchController::class,'index'])->name('index');
            Route::post('/dispatch',[DispatchController::class,'store'])->middleware('throttle:6,1,opensim-dispatch-submit:')->name('store');
            Route::get('/airports',[DispatchController::class,'airports'])->middleware('throttle:60,1,opensim-dispatch-airports:')->name('airports');
            Route::get('/preview',[DispatchController::class,'preview'])->middleware('throttle:60,1,opensim-dispatch-preview:')->name('preview');
            Route::get('/aircraft',[DispatchController::class,'aircraft'])->middleware('throttle:60,1,opensim-dispatch-aircraft:')->name('aircraft');
            Route::post('/cancel-flight',[DispatchController::class,'cancelFlight'])->middleware('throttle:6,1,opensim-dispatch-cancel:')->name('cancel-flight');
        });
        Route::middleware(['web','auth','role:admin'])->prefix('admin/opensim-dispatch')->name('opensimdispatch.admin.')->group(function(){
            Route::get('/',[DispatchController::class,'admin'])->name('index');Route::post('/install',[DispatchController::class,'install'])->name('install');Route::post('/settings',[DispatchController::class,'settings'])->name('settings');
        });
        app(\App\Services\ModuleService::class)->addAdminLink('Free Route Dispatch','/admin/opensim-dispatch','pe-7s-plane');
    }
}
