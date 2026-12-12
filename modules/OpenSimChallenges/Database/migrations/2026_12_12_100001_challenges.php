<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
            // 1. event_challenges
            if (!Schema::hasTable('event_challenges')) {
                Schema::create('event_challenges', function (Blueprint $table) {
                    $table->id();
                    $table->string('title', 150);
                    $table->string('slug', 160)->unique();
                    $table->text('description')->nullable();
                    $table->string('banner_url')->nullable();
                    $table->string('badge_image_url')->nullable();
                    $table->unsignedBigInteger('award_id')->nullable()->index();
                    $table->string('type', 30)->default('tour'); // tour, group_flight, target_hours, target_flights
                    $table->unsignedInteger('target_value')->default(0);
                    $table->dateTime('start_date');
                    $table->dateTime('end_date');
                    $table->string('status', 20)->default('active'); // draft, active, completed, archived
                    $table->boolean('is_public')->default(true);
                    $table->string('route_code', 10)->default('EVNT');
                    $table->unsignedBigInteger('created_by_user_id')->index();
                    $table->timestamps();
                });
            }

            // 2. event_legs
            if (!Schema::hasTable('event_legs')) {
                Schema::create('event_legs', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('event_id')->index();
                    $table->unsignedSmallInteger('leg_number')->default(1);
                    $table->string('title', 120)->nullable();
                    $table->string('dpt_airport_id', 4)->index();
                    $table->string('arr_airport_id', 4)->index();
                    $table->text('route')->nullable();
                    $table->unsignedInteger('distance')->nullable();
                    $table->unsignedInteger('flight_time')->nullable();
                    $table->text('notes')->nullable();
                    $table->timestamps();
                });
            }

            // 3. event_registrations
            if (!Schema::hasTable('event_registrations')) {
                Schema::create('event_registrations', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('event_id')->index();
                    $table->unsignedBigInteger('user_id')->index();
                    $table->string('status', 20)->default('registered'); // registered, in_progress, completed
                    $table->unsignedTinyInteger('progress_percent')->default(0);
                    $table->unsignedSmallInteger('legs_completed_count')->default(0);
                    $table->boolean('award_granted')->default(false);
                    $table->dateTime('award_granted_at')->nullable();
                    $table->dateTime('registered_at');
                    $table->dateTime('completed_at')->nullable();
                    $table->timestamps();

                    $table->unique(['event_id', 'user_id']);
                });
            }

            // 4. event_leg_progress
            if (!Schema::hasTable('event_leg_progress')) {
                Schema::create('event_leg_progress', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('event_registration_id')->index();
                    $table->unsignedBigInteger('event_leg_id')->index();
                    $table->unsignedBigInteger('user_id')->index();
                    $table->string('pirep_id', 36)->nullable()->index();
                    $table->string('status', 20)->default('pending'); // pending, completed
                    $table->dateTime('completed_at')->nullable();
                    $table->timestamps();
                });
            }

    }
    public function down(): void {}
};
