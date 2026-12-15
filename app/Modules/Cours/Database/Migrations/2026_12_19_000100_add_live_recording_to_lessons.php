<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_lessons', function (Blueprint $table) {
            // Lien d'enregistrement posé par la visioconférence (Zoom, Drive pour Meet) ; le replay YouTube/Vimeo reste dans video_url.
            $table->string('live_recording_url', 500)->nullable()->after('live_starts_at');
        });
    }

    public function down(): void
    {
        Schema::table('course_lessons', function (Blueprint $table) {
            $table->dropColumn('live_recording_url');
        });
    }
};
