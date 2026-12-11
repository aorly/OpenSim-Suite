<?php
namespace Modules\OpenSimAcademy\Providers;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use App\Services\ModuleService;
use Modules\OpenSimCore\Services\{FeatureActivation,CapabilityRegistry};
class TypeRatingExamsServiceProvider extends ServiceProvider
{
    public function register(): void {
        $this->mergeConfigFrom(__DIR__.'/../Config/config.php', 'typeratingexams');
    }
    public function boot(): void {
        app(FeatureActivation::class)->assertNoLegacyModule('TypeRatingExams');
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'TypeRatingExams');
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        Route::middleware(['web','auth'])->name('typerating-exams.')->namespace('Modules\OpenSimAcademy\Http\Controllers')->group(__DIR__.'/../Http/Routes/web.php');
        app(ModuleService::class)->addFrontendLink('Type Rating Academy', '/exams', 'bi bi-airplane');
        Route::middleware(['web','auth','role:admin'])->prefix('admin/typerating-exams')->name('typerating-exams.admin.')->namespace('Modules\OpenSimAcademy\Http\Controllers\Admin')->group(__DIR__.'/../Http/Routes/admin.php');
        app(ModuleService::class)->addAdminLink('Type Rating Academy', '/admin/typerating-exams', 'bi bi-journal');
        app(CapabilityRegistry::class)->register('academy.qualifications', 'OpenSimAcademy', app(\Modules\OpenSimAcademy\Services\QualificationAward::class));
    }
}
