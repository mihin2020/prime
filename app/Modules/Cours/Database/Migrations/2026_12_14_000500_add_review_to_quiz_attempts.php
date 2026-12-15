<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_quiz_attempts', function (Blueprint $table) {
            $table->json('review')->nullable()->after('answers')->comment('Points et commentaires du formateur par question rédigée');
        });
    }

    public function down(): void
    {
        Schema::table('course_quiz_attempts', fn (Blueprint $table) => $table->dropColumn('review'));
    }
};
