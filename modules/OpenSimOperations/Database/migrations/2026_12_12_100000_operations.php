<?php
use Illuminate\Database\Migrations\Migration;
use Modules\OpenSimOperations\Services\{MaintenanceService,MaintenancePolicyService,DefectService,PilotMaintenanceNoticeService,PilotPointsService};

return new class extends Migration {
    public function up(): void
    {
        foreach ([MaintenanceService::class,MaintenancePolicyService::class,DefectService::class,PilotMaintenanceNoticeService::class,PilotPointsService::class] as $service) {
            app($service)->ensure();
        }
    }
    public function down(): void {} // These tables may already contain airline history.
};
