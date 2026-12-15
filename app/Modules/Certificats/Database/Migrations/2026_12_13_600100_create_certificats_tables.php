<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module Certificats (CDC §9.5) : modèles, registre des certificats délivrés
 * et compteur de numérotation continue par année.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificate_templates', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('name', 120);
            $table->string('kind', 20)->index();           // certificate | attendance
            $table->string('orientation', 12)->default('landscape');
            $table->char('primary_color', 7)->default('#0A325D');
            $table->char('accent_color', 7)->default('#C19537');
            $table->string('heading', 120);                 // « CERTIFICAT DE RÉUSSITE »
            $table->text('body');                           // texte avec variables {{nom}}, {{formation}}…
            $table->string('compliance_note', 190)->nullable(); // mention réglementaire facultative
            $table->string('signatory_name', 120)->nullable();
            $table->string('signatory_title', 120)->nullable();
            $table->string('signature_path')->nullable();  // image sur disque privé
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('number', 40)->unique();         // PRA-CERT-2027-00001
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('sequence');
            $table->char('verification_code', 10)->unique(); // code public non devinable
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('certificate_template_id')->nullable()->constrained()->nullOnDelete();
            $table->string('subject_type', 30);             // course | cohort | manual
            $table->string('subject_ulid', 40);
            $table->string('title', 255);                   // intitulé figé
            $table->string('holder_name', 190);             // nom du titulaire figé
            $table->string('instructor_name', 190)->nullable();
            $table->decimal('hours', 6, 1)->nullable();
            $table->decimal('score', 5, 1)->nullable();
            $table->string('kind', 20);
            $table->string('compliance_note', 190)->nullable();
            $table->timestamp('issued_at');
            $table->string('status', 12)->default('valid')->index();
            $table->timestamp('revoked_at')->nullable();
            $table->string('revocation_reason', 500)->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('pdf_path')->nullable();
            $table->timestamps();

            // Idempotence de la délivrance : un seul certificat par titulaire et par parcours.
            $table->unique(['user_id', 'subject_type', 'subject_ulid']);
            $table->index(['subject_type', 'subject_ulid']);
        });

        Schema::create('certificate_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('series', 20);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['series', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_sequences');
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('certificate_templates');
    }
};
