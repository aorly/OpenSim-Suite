<?php

use App\Contracts\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('type_rating_exams')) {
            Schema::create('type_rating_exams', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('typerating_id')->nullable()->index();
                $table->unsignedInteger('subfleet_id')->nullable()->index();
                $table->string('title');
                $table->string('aircraft_icao', 10);
                $table->text('description')->nullable();
                $table->unsignedSmallInteger('pass_percentage')->default(80);
                $table->unsignedSmallInteger('time_limit_mins')->default(20);
                $table->unsignedSmallInteger('question_count')->default(10);
                $table->boolean('is_active')->default(true);
                $table->string('badge_image')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('type_rating_questions')) {
            Schema::create('type_rating_questions', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('exam_id')->index();
                $table->text('question');
                $table->string('option_a');
                $table->string('option_b');
                $table->string('option_c');
                $table->string('option_d');
                $table->char('correct_option', 1); // 'A', 'B', 'C', 'D'
                $table->text('explanation')->nullable();
                $table->unsignedSmallInteger('order')->default(1);
                $table->timestamps();

                $table->foreign('exam_id')->references('id')->on('type_rating_exams')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('type_rating_attempts')) {
            Schema::create('type_rating_attempts', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('user_id')->index();
                $table->unsignedInteger('exam_id')->index();
                $table->unsignedSmallInteger('score')->default(0);
                $table->unsignedSmallInteger('total_questions')->default(0);
                $table->decimal('percentage', 5, 2)->default(0.00);
                $table->boolean('passed')->default(false);
                $table->json('answers')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();

                $table->foreign('exam_id')->references('id')->on('type_rating_exams')->onDelete('cascade');
            });
        }
    }

    // Preserve imported qualifications and attempts on rollback.
    public function down() {}
};
