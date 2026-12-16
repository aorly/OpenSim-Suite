<?php
namespace Modules\OpenSimChallenges\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\{Route,Event};
use Modules\OpenSimChallenges\Http\Controllers\BoardController;
use Modules\OpenSimChallenges\Services\ChallengeService;

class OpenSimChallengesServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        app(\Modules\OpenSimCore\Services\FeatureActivation::class)->assertNoLegacyModule('VAEvents');
        app(\Modules\OpenSimCore\Services\CapabilityRegistry::class)->register('pilot.challenges', 'OpenSimChallenges', app(ChallengeService::class));
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        $this->loadViewsFrom(__DIR__.'/../Resources/views','opensimchallenges');
        Route::middleware(['web','auth'])->prefix('challenges')->name('opensimchallenges.')->group(function () {
            Route::get('/',[BoardController::class,'index'])->name('index');
            Route::get('/art/{name}',[BoardController::class,'art'])->where('name','[a-f0-9]{64}\\.(jpg|png|webp)')->name('art');
            Route::post('/submit',[BoardController::class,'submit'])->middleware('throttle:20,1')->name('submit');
        });
        Route::middleware(['web','auth','role:admin'])->prefix('admin/opensim-challenges')->name('opensimchallenges.admin.')->group(function () {
            Route::get('/',[BoardController::class,'admin'])->name('index');
            Route::get('/legs/{id?}',[BoardController::class,'export'])->whereNumber('id')->name('export');
            foreach (['save', 'archive', 'preview', 'artwork'] as $action) {
                Route::post('/'.$action,[BoardController::class,$action])->name($action);
            }
        });
        app(\App\Services\ModuleService::class)->addAdminLink('Manage challenges','/admin/opensim-challenges','pe-7s-note2');
        Event::listen(\App\Events\PirepAccepted::class,[\Modules\OpenSimChallenges\Services\ChallengeService::class,'accepted']);
        Event::listen(\App\Events\PirepRejected::class,[\Modules\OpenSimChallenges\Services\ChallengeService::class,'rejected']);
    }
}
