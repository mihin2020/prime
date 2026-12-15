<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_quizzes', function (Blueprint $table) {
            $table->string('question_order', 12)->default('defined')->after('time_limit_minutes');
            $table->string('layout', 8)->default('single')->after('question_order');
            $table->boolean('hide_previous')->default(false)->after('layout');
            $table->boolean('hide_question_number')->default(false)->after('hide_previous');
        });
        DB::table('course_quizzes')->where('shuffle_questions', true)->update(['question_order' => 'random']);
        Schema::table('course_quizzes', fn (Blueprint $table) => $table->dropColumn('shuffle_questions'));
    }

    public function down(): void
    {
        Schema::table('course_quizzes', fn (Blueprint $table) => $table->boolean('shuffle_questions')->default(false));
        DB::table('course_quizzes')->where('question_order', 'random')->update(['shuffle_questions' => true]);
        Schema::table('course_quizzes', fn (Blueprint $table) => $table->dropColumn(['question_order', 'layout', 'hide_previous', 'hide_question_number']));
    }
};
