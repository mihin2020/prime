<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Les réunions et les participants peuvent aussi se rattacher à une classe en direct d'un cours (leçon). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('live_meetings', function (Blueprint $table) {
            $table->foreignId('cohort_session_id')->nullable()->change();
            $table->foreignId('course_lesson_id')->nullable()->unique()->after('cohort_session_id')->constrained('course_lessons')->cascadeOnDelete();
        });
        Schema::table('live_participants', function (Blueprint $table) {
            $table->foreignId('cohort_session_id')->nullable()->change();
            $table->foreignId('course_lesson_id')->nullable()->after('cohort_session_id')->constrained('course_lessons')->cascadeOnDelete();
            $table->unique(['course_lesson_id', 'identity']);
        });
    }

    public function down(): void
    {
        Schema::table('live_participants', function (Blueprint $table) {
            $table->dropUnique(['course_lesson_id', 'identity']);
            $table->dropConstrainedForeignId('course_lesson_id');
        });
        Schema::table('live_meetings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('course_lesson_id');
        });
    }
};
