<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->boolean('enabled')->default(true);
            $table->string('version', 20)->nullable();
            $table->timestamp('enabled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('group', 60)->default('general')->index();
            $table->string('key', 120)->unique();
            $table->json('value')->nullable();
            $table->boolean('is_secret')->default(false);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->ulid('ulid')->nullable()->unique()->after('id');
            $table->string('first_name', 80)->nullable()->after('name');
            $table->string('last_name', 80)->nullable()->after('first_name');
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('job_title', 120)->nullable()->after('phone');
            $table->string('city', 80)->nullable()->after('job_title');
            $table->string('country', 2)->default('BF')->after('city');
            $table->string('status', 20)->default('active')->index()->after('country');
            $table->string('locale', 5)->default('fr')->after('status');
            $table->timestamp('last_login_at')->nullable();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['ulid', 'first_name', 'last_name', 'phone', 'job_title', 'city', 'country', 'status', 'locale', 'last_login_at']);
        });
        Schema::dropIfExists('settings');
        Schema::dropIfExists('modules');
    }
};
