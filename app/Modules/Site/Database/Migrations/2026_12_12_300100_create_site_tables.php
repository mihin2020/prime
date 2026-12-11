<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tables du module Site institutionnel (CDC §5, §13.1, §13.2, §16.1 CRM-01).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_post_categories', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('site_posts', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('post_category_id')->nullable()->constrained('site_post_categories')->nullOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->string('excerpt', 500)->nullable();
            $table->longText('body');
            $table->json('tags')->nullable();
            $table->unsignedSmallInteger('reading_minutes')->default(1);
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->boolean('is_featured')->default(false);
            $table->string('seo_title', 200)->nullable();
            $table->string('seo_description', 300)->nullable();
            $table->string('cta_label', 160)->nullable();
            $table->string('cta_url', 300)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('site_faqs', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('theme', 80)->index();
            $table->string('question', 300);
            $table->text('answer');
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_published')->default(true)->index();
            $table->boolean('show_on_home')->default(false);
            $table->timestamps();
        });

        Schema::create('site_testimonials', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('author_name', 120);
            $table->string('author_role', 160)->nullable();
            $table->string('organization', 160)->nullable();
            $table->string('location', 120)->nullable();
            $table->text('quote');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_published')->default(true)->index();
            $table->boolean('is_example')->default(false);
            $table->timestamps();
        });

        Schema::create('site_key_figures', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('value', 40)->nullable();
            $table->string('suffix', 40)->nullable();
            $table->string('label', 160);
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_published')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('site_pages', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('slug', 140)->unique();
            $table->string('title', 200);
            $table->string('summary', 300)->nullable();
            $table->longText('body');
            $table->boolean('needs_legal_review')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('name', 120);
            $table->string('email', 190);
            $table->string('phone', 40)->nullable();
            $table->string('subject', 120);
            $table->text('message');
            $table->string('status', 20)->default('new')->index();
            $table->timestamp('consented_at')->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('quote_requests', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('reference', 30)->unique();
            $table->string('status', 30)->default('new')->index();
            // Étape 1 : organisation
            $table->string('organization_name', 190);
            $table->string('organization_type', 40);
            $table->string('location', 160);
            $table->unsignedInteger('participants');
            $table->unsignedInteger('sites')->default(1);
            // Étape 2 : besoins
            $table->json('needs')->nullable();
            $table->string('formula_slug', 160)->nullable();
            $table->json('items')->nullable();
            $table->text('objectives')->nullable();
            $table->string('calendar_constraints', 500)->nullable();
            // Étape 3 : contact
            $table->string('contact_name', 160);
            $table->string('contact_role', 80);
            $table->string('contact_phone', 40);
            $table->string('contact_email', 190);
            // Étape 4 : entretien de cadrage offert
            $table->string('meeting_mode', 20)->default('online');
            $table->timestamp('meeting_at')->nullable();
            $table->timestamp('consented_at')->nullable();
            $table->string('source', 40)->default('site');
            $table->text('internal_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('newsletter_subscribers', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('email', 190)->unique();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('consented_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_subscribers');
        Schema::dropIfExists('quote_requests');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('site_pages');
        Schema::dropIfExists('site_key_figures');
        Schema::dropIfExists('site_testimonials');
        Schema::dropIfExists('site_faqs');
        Schema::dropIfExists('site_posts');
        Schema::dropIfExists('site_post_categories');
    }
};
