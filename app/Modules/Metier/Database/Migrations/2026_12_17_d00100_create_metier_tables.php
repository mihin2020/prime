<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Rattachement souple : organization_id (compte organisation) et mission_id (mission CRM) sans clé étrangère. */
    private function link(Blueprint $t): void
    {
        $t->unsignedBigInteger('organization_id')->nullable()->index();
        $t->unsignedBigInteger('mission_id')->nullable()->index();
    }

    public function up(): void
    {
        // ---- Diagnostic 360° (§16.3) ----------------------------------------------------------
        Schema::create('diagnostic_templates', function (Blueprint $t) {
            $t->id();
            $t->ulid('ulid')->unique();
            $t->string('name', 190);
            $t->string('sector', 120)->nullable();
            $t->text('description')->nullable();
            $t->json('dimensions');
            $t->json('open_questions')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('diagnostics', function (Blueprint $t) {
            $t->id();
            $t->ulid('ulid')->unique();
            $t->foreignId('template_id')->constrained('diagnostic_templates')->restrictOnDelete();
            $t->string('title', 190);
            $t->string('client_name', 190)->nullable();
            $this->link($t);
            $t->string('status', 20)->default('draft');
            $t->json('template_snapshot');
            $t->json('recommendations')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('diagnostic_evaluators', function (Blueprint $t) {
            $t->id();
            $t->ulid('ulid')->unique();
            $t->foreignId('diagnostic_id')->constrained()->cascadeOnDelete();
            $t->string('name', 160);
            $t->string('email', 190)->nullable();
            $t->string('kind', 10);
            $t->timestamp('responded_at')->nullable();
            $t->timestamps();
        });
        // Aucune clé vers l'évaluateur : les réponses sont anonymes.
        Schema::create('diagnostic_responses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('diagnostic_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 10);
            $t->json('scores');
            $t->json('answers')->nullable();
            $t->timestamps();
        });

        // ---- Visite mystère (§16.4) -----------------------------------------------------------
        Schema::create('mystery_grids', function (Blueprint $t) {
            $t->id();
            $t->ulid('ulid')->unique();
            $t->string('name', 190);
            $t->string('sector', 120)->nullable();
            $t->json('sections');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('mystery_visits', function (Blueprint $t) {
            $t->id();
            $t->ulid('ulid')->unique();
            $t->foreignId('grid_id')->constrained('mystery_grids')->restrictOnDelete();
            $t->string('site_name', 190);
            $t->string('site_address', 255)->nullable();
            $this->link($t);
            $t->date('visit_date');
            $t->foreignId('evaluator_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('status', 20)->default('planned');
            $t->json('grid_snapshot');
            $t->json('answers')->nullable();
            $t->text('general_comment')->nullable();
            $t->decimal('score_global', 5, 2)->nullable();
            $t->json('section_scores')->nullable();
            $t->timestamp('submitted_at')->nullable();
            $t->timestamps();
        });
        Schema::create('mystery_photos', function (Blueprint $t) {
            $t->id();
            $t->ulid('ulid')->unique();
            $t->foreignId('visit_id')->constrained('mystery_visits')->cascadeOnDelete();
            $t->string('criterion_key', 40)->nullable();
            $t->string('path', 255);
            $t->string('original_name', 190)->nullable();
            $t->timestamps();
        });

        // ---- Coaching et leadership (§16.5) ---------------------------------------------------
        Schema::create('coaching_programs', function (Blueprint $t) {
            $t->id();
            $t->ulid('ulid')->unique();
            $t->string('kind', 20)->default('individual');
            $t->string('title', 190);
            $t->foreignId('coach_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('coachee_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('coachee_name', 160)->nullable();
            $this->link($t);
            $t->text('objectives')->nullable();
            $t->unsignedSmallInteger('planned_sessions')->default(6);
            $t->date('starts_on')->nullable();
            $t->string('status', 20)->default('active');
            $t->text('summary')->nullable();
            $t->json('milestones')->nullable();
            $t->timestamps();
        });
        Schema::create('coaching_participants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('program_id')->constrained('coaching_programs')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 160);
            $t->string('email', 190)->nullable();
            $t->timestamps();
        });
        Schema::create('coaching_sessions', function (Blueprint $t) {
            $t->id();
            $t->ulid('ulid')->unique();
            $t->foreignId('program_id')->constrained('coaching_programs')->cascadeOnDelete();
            $t->date('held_on');
            $t->unsignedSmallInteger('duration_min')->default(60);
            $t->text('shared_summary')->nullable();
            $t->text('coach_notes')->nullable();
            $t->text('coachee_notes')->nullable();
            $t->json('action_plan')->nullable();
            $t->timestamps();
        });

        // ---- Présentiel et team building (§16.6) ----------------------------------------------
        Schema::create('onsite_sessions', function (Blueprint $t) {
            $t->id();
            $t->ulid('ulid')->unique();
            $t->string('title', 190);
            $t->string('kind', 20)->default('training');
            $t->string('location', 190);
            $t->dateTime('starts_at');
            $t->dateTime('ends_at')->nullable();
            $t->unsignedSmallInteger('capacity')->default(20);
            $t->string('facilitator', 160)->nullable();
            $t->text('agenda')->nullable();
            $this->link($t);
            $t->timestamps();
        });
        Schema::create('onsite_participants', function (Blueprint $t) {
            $t->id();
            $t->ulid('ulid')->unique();
            $t->foreignId('session_id')->constrained('onsite_sessions')->cascadeOnDelete();
            $t->string('name', 160);
            $t->string('email', 190)->nullable();
            $t->timestamp('signed_at')->nullable();
            $t->timestamps();
            $t->unique(['session_id', 'email']);
        });

        // ---- Chartes (§16.7) ------------------------------------------------------------------
        Schema::create('charters', function (Blueprint $t) {
            $t->id();
            $t->ulid('ulid')->unique();
            $t->string('title', 190);
            $t->string('sector', 120)->nullable();
            $t->unsignedSmallInteger('version')->default(1);
            $t->json('blocks');
            $t->timestamps();
        });
        Schema::create('charter_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('charter_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('version');
            $t->json('blocks');
            $t->string('note', 255)->nullable();
            $t->timestamps();
            $t->unique(['charter_id', 'version']);
        });
        Schema::create('charter_distributions', function (Blueprint $t) {
            $t->id();
            $t->ulid('ulid')->unique();
            $t->foreignId('charter_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('version');
            $t->string('organization_name', 190)->nullable();
            $this->link($t);
            $t->timestamps();
        });
        Schema::create('charter_acknowledgements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('distribution_id')->constrained('charter_distributions')->cascadeOnDelete();
            $t->string('name', 160);
            $t->string('email', 190);
            $t->timestamp('acknowledged_at');
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->unique(['distribution_id', 'email']);
        });

        // ---- Enquêtes et impact (§16.8) -------------------------------------------------------
        Schema::create('surveys', function (Blueprint $t) {
            $t->id();
            $t->ulid('ulid')->unique();
            $t->string('title', 190);
            $t->text('description')->nullable();
            $t->boolean('anonymous')->default(true);
            $t->string('status', 20)->default('draft');
            $t->json('questions');
            $t->unsignedBigInteger('before_survey_id')->nullable()->index();
            $this->link($t);
            $t->timestamps();
        });
        Schema::create('survey_invitations', function (Blueprint $t) {
            $t->id();
            $t->ulid('ulid')->unique();
            $t->foreignId('survey_id')->constrained()->cascadeOnDelete();
            $t->string('label', 190)->nullable();
            $t->timestamp('used_at')->nullable();
            $t->timestamps();
        });
        Schema::create('survey_responses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('survey_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('invitation_id')->nullable()->unique();
            $t->string('respondent', 190)->nullable();
            $t->json('answers');
            $t->timestamps();
        });
        Schema::create('impact_indicators', function (Blueprint $t) {
            $t->id();
            $t->ulid('ulid')->unique();
            $t->string('name', 190);
            $t->string('unit', 40)->nullable();
            $t->decimal('baseline', 12, 2);
            $t->decimal('target', 12, 2);
            $this->link($t);
            $t->timestamps();
        });
        Schema::create('impact_measurements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('indicator_id')->constrained('impact_indicators')->cascadeOnDelete();
            $t->date('measured_on');
            $t->decimal('value', 12, 2);
            $t->string('note', 255)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['impact_measurements', 'impact_indicators', 'survey_responses', 'survey_invitations', 'surveys', 'charter_acknowledgements', 'charter_distributions', 'charter_versions', 'charters', 'onsite_participants', 'onsite_sessions', 'coaching_sessions', 'coaching_participants', 'coaching_programs', 'mystery_photos', 'mystery_visits', 'mystery_grids', 'diagnostic_responses', 'diagnostic_evaluators', 'diagnostics', 'diagnostic_templates'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
