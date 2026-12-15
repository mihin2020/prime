<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_organizations', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete()->comment('Compte de l\'espace organisation');
            $table->string('name', 190)->index();
            $table->string('type', 40)->nullable();
            $table->string('sector', 120)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email', 190)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('crm_contacts', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('organization_id')->constrained('crm_organizations')->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('role', 120)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email', 190)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('crm_opportunities', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('organization_id')->constrained('crm_organizations')->cascadeOnDelete();
            $table->unsignedBigInteger('quote_request_id')->nullable()->unique()->comment('Demande du module Site (sans clé étrangère)');
            $table->string('title', 190);
            $table->string('status', 30)->default('new')->index();
            $table->string('source', 30)->default('site');
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('participants')->nullable();
            $table->unsignedBigInteger('amount_estimate')->nullable();
            $table->string('formula_slug', 160)->nullable();
            $table->text('description')->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('meeting_at')->nullable();
            $table->string('lost_reason', 500)->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('crm_interactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opportunity_id')->constrained('crm_opportunities')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 20)->default('note');
            $table->text('body');
            $table->dateTime('occurred_at');
            $table->timestamps();
        });

        Schema::create('crm_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opportunity_id')->constrained('crm_opportunities')->cascadeOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 190);
            $table->date('due_on')->nullable()->index();
            $table->dateTime('done_at')->nullable();
            $table->timestamps();
        });

        Schema::create('crm_counters', function (Blueprint $table) {
            $table->string('key', 60)->primary();
            $table->unsignedInteger('value')->default(0);
        });

        Schema::create('crm_quotes', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('number', 30)->unique();
            $table->string('token', 64)->unique();
            $table->foreignId('organization_id')->constrained('crm_organizations')->cascadeOnDelete();
            $table->foreignId('opportunity_id')->nullable()->constrained('crm_opportunities')->nullOnDelete();
            $table->string('title', 190);
            $table->string('status', 20)->default('draft')->index();
            $table->unsignedInteger('tax_rate_bp')->default(0);
            $table->unsignedBigInteger('subtotal_amount')->default(0);
            $table->unsignedBigInteger('tax_amount')->default(0);
            $table->unsignedBigInteger('total_amount')->default(0);
            $table->date('valid_until');
            $table->text('terms')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->string('decided_by_name', 160)->nullable();
            $table->string('decided_ip', 45)->nullable();
            $table->string('refusal_reason', 1000)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('crm_quote_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->constrained('crm_quotes')->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('description', 400);
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('unit_price')->default(0);
            $table->unsignedTinyInteger('discount_percent')->default(0);
            $table->unsignedBigInteger('total')->default(0);
            $table->timestamps();
        });

        Schema::create('crm_missions', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('organization_id')->constrained('crm_organizations')->cascadeOnDelete();
            $table->foreignId('quote_id')->nullable()->unique()->constrained('crm_quotes')->nullOnDelete();
            $table->string('title', 190);
            $table->string('status', 20)->default('planned')->index();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->timestamps();
        });

        Schema::create('crm_mission_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mission_id')->constrained('crm_missions')->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('title', 80);
            $table->date('due_on')->nullable();
            $table->dateTime('done_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['mission_id', 'position']);
        });

        Schema::create('crm_mission_deliverables', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('mission_id')->constrained('crm_missions')->cascadeOnDelete();
            $table->foreignId('step_id')->nullable()->constrained('crm_mission_steps')->nullOnDelete();
            $table->string('name', 190);
            $table->string('path');
            $table->string('mime', 120)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('crm_mission_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mission_id')->constrained('crm_missions')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['crm_mission_logs', 'crm_mission_deliverables', 'crm_mission_steps', 'crm_missions', 'crm_quote_lines', 'crm_quotes', 'crm_counters', 'crm_tasks', 'crm_interactions', 'crm_opportunities', 'crm_contacts', 'crm_organizations'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
