<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('opensim_charter_coordinates')) {
            Schema::create('opensim_charter_coordinates', function (Blueprint $table) {
                $table->string('airport_id',5)->primary();
                $table->decimal('lat',10,7);
                $table->decimal('lon',10,7);
            });
        }
    }

    public function down(): void { /* Preserve imported reference data. */ }
};