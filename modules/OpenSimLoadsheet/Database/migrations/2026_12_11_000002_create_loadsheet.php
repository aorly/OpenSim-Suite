<?php

use App\Contracts\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('cargo_manifests')) {
            Schema::create('cargo_manifests', function (Blueprint $table) {
                $table->id();
                $table->string('flight_id', 36)->nullable()->index();
                $table->string('pirep_id', 36)->nullable()->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedInteger('aircraft_id')->nullable();
                $table->unsignedSmallInteger('pax_count')->default(0);
                $table->unsignedSmallInteger('bag_count')->default(0);
                $table->unsignedInteger('cargo_kg')->default(0);
                $table->unsignedInteger('fuel_kg')->nullable();
                $table->unsignedSmallInteger('pax_weight_kg')->default(84);
                $table->unsignedSmallInteger('bag_weight_kg')->default(13);
                $table->unsignedInteger('payload_kg')->nullable();
                $table->unsignedInteger('zfw_kg')->nullable();
                $table->unsignedInteger('tow_kg')->nullable();
                $table->decimal('cg_pct', 5, 2)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }
    public function down() { /* Preserve existing airline records. */ }
};
