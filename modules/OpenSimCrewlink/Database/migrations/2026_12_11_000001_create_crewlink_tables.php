<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('shared_cockpit_listings')) {
            Schema::create('shared_cockpit_listings', function(Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('user_id')->index();
                $table->string('flight_number', 100);
                $table->string('dpt_airport_id', 10);
                $table->string('arr_airport_id', 10);
                $table->string('aircraft_type', 100);
                $table->string('simulator', 60);
                $table->string('connection_tool', 60);
                $table->dateTime('departure_time')->index();
                $table->string('required_role', 60);
                $table->string('discord_tag', 100)->default('');
                $table->text('notes')->nullable();
                $table->string('status', 20)->default('open')->index();
                $table->unsignedInteger('paired_user_id')->nullable();
                $table->string('paired_role', 60)->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('shared_cockpit_requests')) {
            Schema::create('shared_cockpit_requests', function(Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('listing_id');
                $table->unsignedInteger('user_id');
                $table->string('proposed_role', 60);
                $table->string('discord_tag', 100)->default('');
                $table->text('message')->nullable();
                $table->string('status', 20)->default('pending');
                $table->timestamps();
                $table->unique(['listing_id','user_id']);
                $table->foreign('listing_id')->references('id')->on('shared_cockpit_listings')->onDelete('cascade');
            });
        }
    }
    // Keep operational history on rollback; uninstall is an explicit backed-up action.
    public function down(): void {}
};
