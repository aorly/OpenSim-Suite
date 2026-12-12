<?php
use Illuminate\Database\Migrations\Migration;
use Modules\OpenSimHangar\Services\FleetRegistryService;

return new class extends Migration {
    public function up(): void
    {
        $registry = app(FleetRegistryService::class);
        $registry->ensure();
        $registry->syncExisting();
    }
    public function down(): void { /* Preserve fleet profiles and operational data. */ }
};
