<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Secteurs, catalogue d'éléments vendables, formules, composition,
 * versions de formule et remises automatiques (CDC §16.9, CPN-05).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offer_sectors', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('icon', 60)->nullable();
            $table->string('image')->nullable();
            $table->unsignedInteger('position')->default(0)->index();
            $table->string('status', 20)->default('draft')->index();
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('offer_items', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('type', 30)->index();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('summary', 500)->nullable();
            $table->text('description')->nullable();
            $table->text('objective')->nullable();
            $table->json('contents')->nullable();
            $table->json('steps')->nullable();
            $table->string('format')->nullable();
            $table->string('deliverable')->nullable();
            $table->string('audience')->nullable();
            $table->string('unit', 20)->default('flat');
            $table->unsignedSmallInteger('unit_quantity')->default(1);
            $table->unsignedBigInteger('base_price')->nullable();
            $table->char('currency', 3)->default('XOF');
            $table->string('price_display', 10)->default('from');
            $table->json('faq')->nullable();
            $table->boolean('is_featured')->default(false)->index();
            $table->string('status', 20)->default('draft')->index();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('offer_item_sector', function (Blueprint $table) {
            $table->foreignId('offer_item_id')->constrained('offer_items')->cascadeOnDelete();
            $table->foreignId('offer_sector_id')->constrained('offer_sectors')->cascadeOnDelete();
            $table->primary(['offer_item_id', 'offer_sector_id']);
        });

        Schema::create('offer_formulas', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('audience')->nullable();
            $table->string('duration')->nullable();
            $table->text('description')->nullable();
            $table->string('badge', 60)->nullable();
            $table->unsignedInteger('position')->default(0)->index();
            $table->string('pricing_mode', 20)->default('quote');
            $table->unsignedBigInteger('price')->nullable();
            $table->unsignedSmallInteger('billable_days')->nullable();
            $table->char('currency', 3)->default('XOF');
            $table->string('price_display', 10)->default('quote');
            $table->boolean('show_details')->default(true);
            $table->json('installments')->nullable();
            $table->string('installments_note')->nullable();
            $table->text('conditions')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('offer_formula_sector', function (Blueprint $table) {
            $table->foreignId('offer_formula_id')->constrained('offer_formulas')->cascadeOnDelete();
            $table->foreignId('offer_sector_id')->constrained('offer_sectors')->cascadeOnDelete();
            $table->primary(['offer_formula_id', 'offer_sector_id']);
        });

        Schema::create('offer_formula_items', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('offer_formula_id')->constrained('offer_formulas')->cascadeOnDelete();
            $table->foreignId('offer_item_id')->constrained('offer_items')->cascadeOnDelete();
            $table->string('kind', 10)->default('included');
            $table->unsignedBigInteger('option_price')->nullable();
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['offer_formula_id', 'offer_item_id']);
        });

        Schema::create('offer_formula_versions', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('offer_formula_id')->constrained('offer_formulas')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->json('snapshot');
            $table->char('checksum', 64);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->unique(['offer_formula_id', 'version']);
        });

        Schema::create('offer_discount_rules', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('name');
            $table->string('scope', 20);
            $table->foreignId('offer_sector_id')->nullable()->constrained('offer_sectors')->cascadeOnDelete();
            $table->foreignId('offer_formula_id')->nullable()->constrained('offer_formulas')->cascadeOnDelete();
            $table->string('type', 20);
            $table->unsignedInteger('threshold');
            $table->unsignedTinyInteger('percent');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_discount_rules');
        Schema::dropIfExists('offer_formula_versions');
        Schema::dropIfExists('offer_formula_items');
        Schema::dropIfExists('offer_formula_sector');
        Schema::dropIfExists('offer_formulas');
        Schema::dropIfExists('offer_item_sector');
        Schema::dropIfExists('offer_items');
        Schema::dropIfExists('offer_sectors');
    }
};
