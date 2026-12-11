<?php

use App\Contracts\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    public function up()
    {
        $this->createTables();
        if (!Schema::hasColumn('flight_gate_assignments','opensim_bid_id')) {
            Schema::table('flight_gate_assignments', function (Blueprint $table) {
                $table->unsignedBigInteger('opensim_bid_id')->nullable()->index();
            });
        }
    }

    private function createTables()
    {
        if (!Schema::hasTable('airport_gates')) {
            Schema::create('airport_gates', function (Blueprint $table) {
                $table->increments('id');
                $table->string('airport_id', 5)->index();
                $table->string('terminal', 50)->nullable();
                $table->string('concourse', 50)->nullable();
                $table->string('gate_number', 50);
                $table->string('gate_type', 30)->default('jetway'); // jetway, remote, walkup, cargo
                $table->string('allowed_sizes', 100)->default('all'); // turboprop, narrowbody, widebody, all
                $table->string('preferred_airlines', 100)->nullable();
                $table->string('coordinates', 100)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['airport_id', 'gate_number']);
            });
        }

        if (!Schema::hasTable('flight_gate_assignments')) {
            Schema::create('flight_gate_assignments', function (Blueprint $table) {
                $table->increments('id');
                $table->string('flight_id', 40)->nullable()->index();
                $table->string('flight_number', 20)->index();
                $table->unsignedInteger('user_id')->nullable()->index();
                $table->string('aircraft_type', 10)->nullable();
                $table->string('dpt_airport_id', 5)->index();
                $table->string('arr_airport_id', 5)->index();
                $table->unsignedInteger('dpt_gate_id')->nullable()->index();
                $table->unsignedInteger('arr_gate_id')->nullable()->index();
                $table->string('dpt_gate_text', 100);
                $table->string('arr_gate_text', 100);
                $table->string('status', 30)->default('assigned'); // assigned, boarding, departed, completed
                $table->timestamp('assigned_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down() { /* Preserve existing airline records. */ }
};
