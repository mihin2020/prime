<?php

use App\Modules\Notifications\Services\DefaultTemplates;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        Schema::create('reminder_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cohort_session_id');
            $table->unsignedBigInteger('user_id');
            $table->string('kind', 10)->comment('24h ou 1h');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->unique(['cohort_session_id', 'user_id', 'kind'], 'reminder_logs_unique');
        });

        Schema::create('mail_templates', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->string('name');
            $table->string('subject');
            $table->text('body');
            $table->json('variables')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('mail_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('to');
            $table->string('template_key', 60)->nullable()->index();
            $table->string('subject');
            $table->string('status', 20)->default('queued');
            $table->timestamps();
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('title');
            $table->text('content');
            $table->string('audience', 20)->default('all')->index();
            $table->unsignedBigInteger('cohort_id')->nullable()->index();
            $table->boolean('is_published')->default(true);
            $table->dateTime('publish_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->boolean('pinned')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('subject');
            $table->string('category', 20)->default('other');
            $table->string('status', 20)->default('open')->index();
            $table->string('priority', 20)->default('normal');
            $table->timestamps();
        });

        Schema::create('support_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->boolean('is_internal')->default(false);
            $table->json('attachments')->nullable();
            $table->timestamps();
        });

        $now = now();
        foreach (DefaultTemplates::all() as $key => $t) {
            DB::table('mail_templates')->insert([
                'key' => $key, 'name' => $t['name'], 'subject' => $t['subject'], 'body' => $t['body'],
                'variables' => json_encode($t['variables']), 'active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        foreach (['support_messages', 'support_tickets', 'announcements', 'mail_logs', 'mail_templates', 'reminder_logs'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
