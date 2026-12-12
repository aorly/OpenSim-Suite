<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('charter_requests')) {
            Schema::create('charter_requests', function (Blueprint $table) {
                $table->id();
                $table->string('title', 120);
                $table->text('description')->nullable();
                $table->string('dpt_airport_id', 4)->index();
                $table->string('arr_airport_id', 4)->index();
                $table->unsignedBigInteger('aircraft_id')->nullable()->index();
                $table->string('aircraft_type', 80)->nullable();
                $table->unsignedSmallInteger('pax_count')->default(0);
                $table->unsignedInteger('cargo_kg')->nullable()->default(0);
                $table->string('priority', 20)->default('normal');
                $table->string('status', 20)->default('open');
                $table->unsignedBigInteger('posted_by_user_id')->index();
                $table->unsignedBigInteger('accepted_by_user_id')->nullable()->index();
                $table->string('flight_id', 36)->nullable();
                $table->string('pirep_id', 36)->nullable();
                $table->timestamp('accepted_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
            });
        } else {
            if (!Schema::hasColumn('charter_requests', 'aircraft_id')) {
                Schema::table('charter_requests', function (Blueprint $table) {
                    $table->unsignedBigInteger('aircraft_id')->nullable()->index()->after('arr_airport_id');
                });
            }
        }
        if (!Schema::hasTable('opensim_charter_runways')) {
            Schema::create('opensim_charter_runways', function (Blueprint $table) {
                $table->id();
                $table->string('airport_id', 5);
                $table->string('designator', 8);
                $table->integer('length_m');
                $table->integer('width_m');
                $table->integer('tora_m')->nullable();
                $table->integer('lda_m')->nullable();
                $table->string('surface', 16);
                $table->boolean('closed')->default(false);
                $table->timestamps();
                $table->unique(['airport_id','designator']);
            });
        }
    }

    public function down(): void { /* Keep mission history and operator-supplied runways. */ }
};
