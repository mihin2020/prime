<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('builder_pages', function (Blueprint $table) {
            // Page existante du site (accueil, contact, en-tête…) personnalisée dans l'éditeur ; null = page libre.
            $table->string('system_key', 80)->nullable()->unique()->after('slug');
        });

        Schema::create('builder_templates', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('name', 120);
            $table->json('blocks');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('builder_templates');
        Schema::table('builder_pages', fn (Blueprint $table) => $table->dropColumn('system_key'));
    }
};
