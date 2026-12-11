<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (Schema::hasTable('pax_flight_reviews')) return;
        Schema::create('pax_flight_reviews', function(Blueprint $table) {
            $table->increments('id');
            $table->string('pirep_id', 36)->unique();
            $table->unsignedInteger('user_id')->index();
            $table->string('flight_number', 100);
            $table->string('dpt_airport_id', 10);
            $table->string('arr_airport_id', 10);
            $table->unsignedInteger('pax_count')->nullable();
            $table->unsignedInteger('cargo_weight')->nullable();
            $table->unsignedSmallInteger('satisfaction_score')->nullable();
            $table->string('comfort_rating');
            $table->string('landing_rating');
            $table->string('purser_name');
            $table->text('purser_report');
            $table->json('passenger_reviews')->nullable();
            $table->string('cargo_condition');
            $table->timestamps();
        });
    }
    public function down(): void {}
};
