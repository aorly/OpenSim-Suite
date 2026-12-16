<?php
use Illuminate\Database\Migrations\Migration;
use Modules\OpenSimOperations\Services\AirlineFundingService;
return new class extends Migration {
    public function up(): void { app(AirlineFundingService::class)->ensure(); }
    public function down(): void {} // Keep historical journal references.
};
