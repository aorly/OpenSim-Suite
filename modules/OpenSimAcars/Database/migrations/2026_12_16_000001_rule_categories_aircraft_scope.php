<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('jgo_acars_rules')) {
            $categoryMissing = !Schema::hasColumn('jgo_acars_rules', 'category');
            $scopeMissing = !Schema::hasColumn('jgo_acars_rules', 'aircraft_scope');
            if ($categoryMissing || $scopeMissing) {
                Schema::table('jgo_acars_rules', function (Blueprint $table) use ($categoryMissing, $scopeMissing) {
                    if ($categoryMissing) $table->string('category', 60)->default('General');
                    if ($scopeMissing) $table->json('aircraft_scope')->nullable();
                });
            }
            foreach (app(\Modules\OpenSimAcars\Services\AcarsRuleCatalog::class)->templates() as $key => $template) {
                DB::table('jgo_acars_rules')->where('rule_key', $key)->where('category', 'General')
                    ->update(['category' => $template['category'] ?? 'General']);
            }
        }
        if (Schema::hasTable('jgo_acars_flight_telemetry') && !Schema::hasColumn('jgo_acars_flight_telemetry', 'rule_scopes')) {
            Schema::table('jgo_acars_flight_telemetry', fn (Blueprint $table) => $table->json('rule_scopes')->nullable());
        }
    }

    public function down(): void {}
};
