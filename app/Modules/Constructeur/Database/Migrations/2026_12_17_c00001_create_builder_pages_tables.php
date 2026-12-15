<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('builder_pages', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('title', 160);
            $table->string('slug', 120)->unique();
            $table->string('status', 20)->default('draft')->index();
            $table->json('blocks');
            $table->json('draft_blocks')->nullable();
            $table->string('seo_title', 160)->nullable();
            $table->string('seo_description', 300)->nullable();
            $table->string('seo_image', 255)->nullable();
            $table->timestamp('publish_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('builder_page_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('builder_page_id')->constrained('builder_pages')->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->string('title', 160);
            $table->string('note', 60)->nullable();
            $table->json('blocks');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['builder_page_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('builder_page_versions');
        Schema::dropIfExists('builder_pages');
    }
};
