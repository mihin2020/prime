<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('name', 150);
            $table->string('slug', 170)->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('price')->comment('FCFA par période');
            $table->string('period', 20)->default('monthly');
            $table->unsignedSmallInteger('trial_days')->default(0);
            $table->string('status', 20)->default('draft')->index();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        // Cours inclus : référence par ulid (module Cours), sans clé étrangère.
        Schema::create('subscription_plan_courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('subscription_plans')->cascadeOnDelete();
            $table->ulid('course_ulid')->index();
            $table->unique(['plan_id', 'course_ulid']);
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('subscription_plans')->restrictOnDelete();
            $table->string('status', 20)->default('active')->index();
            $table->dateTime('started_at');
            $table->dateTime('trial_ends_at')->nullable();
            $table->dateTime('current_period_start');
            $table->dateTime('current_period_end')->index();
            $table->boolean('auto_renew')->default(true);
            $table->dateTime('cancelled_at')->nullable();
            $table->dateTime('ended_at')->nullable()->comment('Fin immédiate (remboursement)');
            $table->dateTime('reminder_sent_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'plan_id']);
        });

        // Un paiement par ligne de commande (index unique = idempotence de OrderPaid).
        Schema::create('subscription_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('order_id')->nullable()->index()->comment('Module Commerce (sans clé étrangère)');
            $table->string('order_ulid', 26)->nullable();
            $table->unsignedBigInteger('order_item_id')->unique();
            $table->unsignedInteger('amount')->default(0);
            $table->string('kind', 20)->default('initial')->comment('initial | trial | renewal');
            $table->dateTime('period_start');
            $table->dateTime('period_end');
            $table->dateTime('refunded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_payments');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('subscription_plan_courses');
        Schema::dropIfExists('subscription_plans');
    }
};
