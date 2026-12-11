<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Programmes certifiants, cohortes, créneaux, séances, inscriptions et présences (CDC §16.10).
 * Les heures sont stockées en UTC (= GMT, fuseau de référence COH-04).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programmes', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('badge', 40)->nullable()->comment('Étiquette courte des cartes (ex. PCMS)');
            $table->string('color', 9)->nullable()->comment('Couleur du bandeau des cartes');
            $table->string('subtitle', 500)->nullable();
            $table->json('sectors')->nullable();
            $table->json('outcomes')->nullable();
            $table->json('weekly_content')->nullable();
            $table->string('compliance')->nullable();
            $table->json('tools')->nullable();
            $table->text('prerequisites')->nullable();
            $table->string('visual_path')->nullable();
            $table->unsignedInteger('price')->nullable()->comment('FCFA ; null = tarif communiqué prochainement');
            $table->char('currency', 3)->default('XOF');
            $table->string('status', 20)->default('draft')->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('programme_instructor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programme_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unique(['programme_id', 'user_id']);
        });

        Schema::create('cohorts', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('programme_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 20)->default('draft')->index();
            $table->unsignedInteger('capacity')->nullable();
            $table->unsignedInteger('price')->nullable()->comment('FCFA ; null = tarif du programme');
            $table->json('installment_plans')->nullable();
            $table->date('enrollment_deadline')->nullable();
            $table->string('meeting_url', 500)->nullable();
            $table->boolean('allow_late_enrollment')->default(false);
            $table->unsignedSmallInteger('recording_access_months')->nullable()->comment('null = illimité');
            $table->unsignedTinyInteger('min_attendance_percent')->default(80);
            $table->string('final_validation', 20)->default('none');
            $table->unsignedTinyInteger('final_min_score')->nullable();
            $table->string('short_code', 40)->unique();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['programme_id', 'starts_on']);
        });

        Schema::create('cohort_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cohort_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday')->comment('ISO : 1 = lundi … 7 = dimanche');
            $table->time('starts_at')->comment('GMT');
            $table->time('ends_at')->comment('GMT');
            $table->timestamps();
        });

        Schema::create('cohort_excluded_dates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cohort_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('reason')->nullable();
            $table->timestamps();
            $table->unique(['cohort_id', 'date']);
        });

        Schema::create('cohort_sessions', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('cohort_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('number');
            $table->string('title')->nullable();
            $table->dateTime('starts_at')->index()->comment('UTC');
            $table->dateTime('ends_at')->comment('UTC');
            $table->dateTime('original_starts_at')->nullable()->comment('Date prévue avant report');
            $table->string('status', 20)->default('scheduled')->index();
            $table->string('meeting_url', 500)->nullable();
            $table->string('recording_url', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('cohort_enrollments', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('cohort_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('pending')->index();
            $table->string('source', 20)->default('site')->index();
            $table->unsignedBigInteger('order_item_id')->nullable()->index()->comment('Ligne de commande du module Commerce (sans clé étrangère)');
            $table->dateTime('enrolled_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->unsignedTinyInteger('final_score')->nullable();
            $table->boolean('final_passed')->nullable();
            $table->timestamps();
            $table->unique(['cohort_id', 'user_id']);
        });

        Schema::create('cohort_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cohort_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('minutes')->nullable();
            $table->boolean('present')->default(false);
            $table->boolean('manual')->default(false);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['cohort_session_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cohort_attendances');
        Schema::dropIfExists('cohort_enrollments');
        Schema::dropIfExists('cohort_sessions');
        Schema::dropIfExists('cohort_excluded_dates');
        Schema::dropIfExists('cohort_slots');
        Schema::dropIfExists('cohorts');
        Schema::dropIfExists('programme_instructor');
        Schema::dropIfExists('programmes');
    }
};
