<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module Cours (CDC §8 et §9.1 à 9.3) : référentiels, cours, curriculum, quiz,
 * devoirs, inscriptions, progression, notes, avis, liste de souhaits et packs.
 * Le lien vers une cohorte se fait par son ULID (`cohort_ulid`), sans clé étrangère :
 * le module Programmes reste facultatif.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_categories', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('parent_id')->nullable()->constrained('course_categories')->nullOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('description', 500)->nullable();
            $table->string('color', 9)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('title', 150);
            $table->string('slug', 170)->unique();
            $table->string('subtitle', 250)->nullable();
            $table->longText('description')->nullable()->comment('HTML filtré par Purify');
            $table->json('objectives')->nullable();
            $table->text('prerequisites')->nullable();
            $table->text('audience')->nullable();
            $table->string('visual_path')->nullable();
            $table->string('intro_video_url', 500)->nullable();
            $table->foreignId('category_id')->nullable()->constrained('course_categories')->nullOnDelete();
            $table->string('level', 20)->default('beginner')->index();
            $table->char('language', 2)->default('fr');
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->unsignedInteger('price')->default(0)->comment('FCFA ; 0 = gratuit');
            $table->unsignedInteger('compare_at_price')->nullable()->comment('Prix barré affiché');
            $table->char('currency', 3)->default('XOF');
            $table->string('status', 20)->default('draft')->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->ulid('cohort_ulid')->nullable()->index()->comment('Cours réservé aux inscrits de cette cohorte (module Programmes)');
            $table->unsignedSmallInteger('access_days')->nullable()->comment('null = accès illimité');
            $table->boolean('require_all_lessons')->default(true);
            $table->boolean('require_quizzes')->default(true);
            $table->boolean('require_assignments')->default(true);
            $table->string('recognition', 20)->default('certificate');
            $table->string('review_note', 500)->nullable()->comment('Motif du dernier refus de publication');
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('course_instructor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->unique(['course_id', 'user_id']);
        });

        Schema::create('course_chapters', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150);
            $table->string('summary', 500)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->index(['course_id', 'position']);
        });

        Schema::create('course_lessons', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('chapter_id')->constrained('course_chapters')->cascadeOnDelete();
            $table->string('title', 150);
            $table->string('type', 20)->index();
            $table->string('summary', 500)->nullable();
            $table->longText('content')->nullable()->comment('Leçon de lecture : HTML filtré par Purify');
            $table->string('video_source', 20)->nullable();
            $table->string('video_url', 500)->nullable();
            $table->string('file_path')->nullable()->comment('Disque privé « local »');
            $table->string('file_name')->nullable();
            $table->string('file_mime', 120)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('external_url', 500)->nullable();
            $table->dateTime('live_starts_at')->nullable();
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->boolean('is_preview')->default(false);
            $table->boolean('is_required')->default(true);
            $table->unsignedSmallInteger('drip_days')->nullable()->comment('Disponible X jours après l’inscription');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->index(['chapter_id', 'position']);
        });

        Schema::create('course_quizzes', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->unique()->constrained('course_lessons')->cascadeOnDelete();
            $table->text('instructions')->nullable();
            $table->unsignedTinyInteger('pass_percent')->default(70);
            $table->unsignedSmallInteger('max_attempts')->nullable()->comment('null = illimité');
            $table->unsignedSmallInteger('time_limit_minutes')->nullable();
            $table->boolean('shuffle_questions')->default(false);
            $table->boolean('shuffle_answers')->default(false);
            $table->unsignedSmallInteger('draw_count')->nullable()->comment('Tirage aléatoire de N questions');
            $table->string('show_answers', 20)->default('after_submit');
            $table->timestamps();
        });

        Schema::create('course_questions', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->text('prompt');
            $table->unsignedTinyInteger('points')->default(1);
            $table->json('options')->nullable()->comment('[{key, text}]');
            $table->json('correct')->comment('Clés correctes ou réponses acceptées : jamais envoyé au navigateur avant correction');
            $table->text('explanation')->nullable();
            $table->timestamps();
        });

        Schema::create('course_quiz_question', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained('course_quizzes')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('course_questions')->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->unique(['quiz_id', 'question_id']);
        });

        Schema::create('course_assignments', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->unique()->constrained('course_lessons')->cascadeOnDelete();
            $table->longText('instructions')->nullable();
            $table->json('attachments')->nullable()->comment('Pièces jointes sur disque privé');
            $table->dateTime('due_at')->nullable();
            $table->string('grading', 20)->default('score');
            $table->unsignedTinyInteger('pass_score')->default(10)->comment('Sur 20');
            $table->boolean('allow_text')->default(true);
            $table->unsignedTinyInteger('max_files')->default(3);
            $table->timestamps();
        });

        Schema::create('course_enrollments', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('active')->index();
            $table->string('source', 20)->default('free')->index();
            $table->unsignedBigInteger('order_item_id')->nullable()->index()->comment('Ligne de commande du module Commerce (sans clé étrangère)');
            $table->ulid('bundle_ulid')->nullable()->index();
            $table->dateTime('enrolled_at');
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->unsignedBigInteger('last_lesson_id')->nullable();
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['course_id', 'user_id']);
        });

        Schema::create('course_lesson_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained('course_enrollments')->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained('course_lessons')->cascadeOnDelete();
            $table->dateTime('completed_at');
            $table->timestamps();
            $table->unique(['enrollment_id', 'lesson_id']);
        });

        Schema::create('course_quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('quiz_id')->constrained('course_quizzes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->json('questions')->comment('Questions tirées et ordre des réponses');
            $table->json('answers')->nullable();
            $table->unsignedInteger('score')->nullable();
            $table->unsignedInteger('max_score')->nullable();
            $table->unsignedTinyInteger('percent')->nullable();
            $table->boolean('passed')->nullable();
            $table->dateTime('started_at');
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->timestamps();
            $table->index(['quiz_id', 'user_id']);
        });

        Schema::create('course_submissions', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('assignment_id')->constrained('course_assignments')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('content')->nullable();
            $table->json('files')->nullable()->comment('Fichiers sur disque privé, noms aléatoires');
            $table->string('status', 20)->default('submitted')->index();
            $table->unsignedTinyInteger('attempt')->default(1);
            $table->boolean('is_late')->default(false);
            $table->unsignedTinyInteger('score')->nullable();
            $table->boolean('passed')->nullable();
            $table->text('feedback')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('submitted_at');
            $table->dateTime('graded_at')->nullable();
            $table->timestamps();
            $table->unique(['assignment_id', 'user_id']);
        });

        Schema::create('course_lesson_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained('course_lessons')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
            $table->unique(['user_id', 'lesson_id']);
        });

        Schema::create('course_reviews', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamps();
            $table->unique(['course_id', 'user_id']);
        });

        Schema::create('course_wishlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['course_id', 'user_id']);
        });

        Schema::create('course_bundles', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('title', 150);
            $table->string('slug', 170)->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('price')->default(0);
            $table->char('currency', 3)->default('XOF');
            $table->string('status', 20)->default('draft')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('course_bundle_course', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bundle_id')->constrained('course_bundles')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->unique(['bundle_id', 'course_id']);
        });
    }

    public function down(): void
    {
        foreach ([
            'course_bundle_course', 'course_bundles', 'course_wishlists', 'course_reviews', 'course_lesson_notes',
            'course_submissions', 'course_quiz_attempts', 'course_lesson_progress', 'course_enrollments',
            'course_assignments', 'course_quiz_question', 'course_questions', 'course_quizzes', 'course_lessons',
            'course_chapters', 'course_instructor', 'courses', 'course_categories',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
