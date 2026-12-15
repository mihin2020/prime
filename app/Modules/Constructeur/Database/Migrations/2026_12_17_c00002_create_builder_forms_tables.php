<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('builder_forms', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('name', 120);
            $table->json('fields');
            $table->string('notify_email', 190)->nullable();
            $table->string('submit_label', 60)->default('Envoyer');
            $table->string('success_message', 300)->default('Merci, votre demande a bien été envoyée.');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('builder_form_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('builder_form_id')->constrained('builder_forms')->cascadeOnDelete();
            $table->json('data');
            $table->string('ip_hash', 64)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('builder_form_submissions');
        Schema::dropIfExists('builder_forms');
    }
};
