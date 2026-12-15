<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('owner_user_id')->constrained('users')->restrictOnDelete();
            $table->string('name', 190);
            $table->string('sector', 120)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email', 190)->nullable();
            $table->timestamps();
            $table->unique('owner_user_id');
        });

        Schema::create('organization_members', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 160);
            $table->string('email', 190);
            $table->string('phone', 40)->nullable();
            $table->string('role', 20)->default('member');
            $table->string('status', 20)->default('invited')->index();
            $table->dateTime('invited_at')->nullable();
            $table->dateTime('joined_at')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'email']);
        });

        Schema::create('organization_seat_requests', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('subject_ulid', 26);
            $table->unsignedSmallInteger('quantity');
            $table->json('member_ids');
            $table->string('status', 20)->default('pending')->index();
            $table->timestamps();
        });

        Schema::create('organization_seats', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('subject_ulid', 26);
            $table->unsignedBigInteger('order_item_id')->nullable()->comment('Ligne de commande du module Commerce (sans clé étrangère)');
            $table->unsignedSmallInteger('position')->default(1);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('available')->index();
            $table->dateTime('assigned_at')->nullable();
            $table->timestamps();
            $table->unique(['order_item_id', 'position']);
        });
    }

    public function down(): void
    {
        foreach (['organization_seats', 'organization_seat_requests', 'organization_members', 'organizations'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
