<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('builder_menus', function (Blueprint $table) {
            $table->id();
            $table->string('location', 30)->unique();
            $table->json('items');
            $table->timestamps();
        });

        Schema::create('builder_media', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('path', 255)->unique();
            $table->string('original_name', 190);
            $table->string('mime', 80);
            $table->unsignedInteger('size');
            $table->string('alt', 190)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('builder_redirects', function (Blueprint $table) {
            $table->id();
            $table->string('from_path', 190)->unique();
            $table->string('to_path', 500);
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->unsignedInteger('hits')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('builder_redirects');
        Schema::dropIfExists('builder_media');
        Schema::dropIfExists('builder_menus');
    }
};
