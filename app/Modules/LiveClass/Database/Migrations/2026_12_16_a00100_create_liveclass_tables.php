<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Réunion créée chez le prestataire pour une séance de cohorte.
        Schema::create('live_meetings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cohort_session_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('provider', 30);
            $table->string('meeting_id', 100)->index();
            $table->string('passcode', 50)->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->dateTime('attendance_processed_at')->nullable();
            $table->string('recording_url', 500)->nullable()->comment('Dernier lien posé par la synchronisation');
            $table->dateTime('recording_synced_at')->nullable();
            $table->timestamps();
        });

        // Participants relevés (une ligne par identité et par séance).
        Schema::create('live_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cohort_session_id')->constrained()->cascadeOnDelete();
            $table->string('identity', 191)->comment('Adresse e-mail en minuscules, sinon « nom: » + nom');
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->unsignedSmallInteger('minutes')->default(0);
            $table->dateTime('first_join_at')->nullable();
            $table->dateTime('last_leave_at')->nullable();
            $table->foreignId('matched_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('pending')->index()->comment('matched | pending | ignored');
            $table->timestamps();
            $table->unique(['cohort_session_id', 'identity']);
        });

        // Journal des événements reçus (idempotence : index unique sur l'empreinte du corps).
        Schema::create('live_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 30);
            $table->string('event_key', 64)->unique();
            $table->string('type', 80)->index();
            $table->string('meeting_id', 100)->nullable()->index();
            $table->string('status', 20)->default('received')->index();
            $table->text('error')->nullable();
            $table->dateTime('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_events');
        Schema::dropIfExists('live_participants');
        Schema::dropIfExists('live_meetings');
    }
};
