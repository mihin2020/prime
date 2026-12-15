<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Constructeur : progression dans l'ordre, FAQ, date d'ouverture et fichiers joints d'une leçon (CDC §8.2 et §8.3). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->boolean('is_sequential')->default(false)->comment('Leçons à suivre dans l’ordre');
            $table->json('faq')->nullable()->comment('[{question, answer}]');
        });
        Schema::table('course_lessons', function (Blueprint $table) {
            $table->dateTime('available_on')->nullable()->comment('Date d’ouverture fixe (GMT)');
            $table->json('attachments')->nullable()->comment('Fichiers joints sur disque privé');
        });
    }

    public function down(): void
    {
        Schema::table('courses', fn (Blueprint $table) => $table->dropColumn(['is_sequential', 'faq']));
        Schema::table('course_lessons', fn (Blueprint $table) => $table->dropColumn(['available_on', 'attachments']));
    }
};
