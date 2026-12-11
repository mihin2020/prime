<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tables du module Commerce (CDC §10) : paniers, coupons, commandes, échéances,
 * paiements, journal des webhooks, factures et remboursements.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('coupon_code', 40)->nullable();
            $table->timestamps();
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->string('purchasable_type', 40);
            $table->string('purchasable_ulid', 26);
            $table->unsignedInteger('quantity')->default(1);
            $table->string('source', 60)->nullable();
            $table->timestamps();
            $table->unique(['cart_id', 'purchasable_type', 'purchasable_ulid']);
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('code', 40)->unique();
            $table->string('description', 190)->nullable();
            $table->string('scope', 20)->default('global');
            $table->json('scope_types')->nullable();
            $table->string('discount_type', 20);
            $table->unsignedInteger('value');
            $table->unsignedInteger('max_uses_per_user')->nullable();
            $table->unsignedInteger('max_uses_total')->nullable();
            $table->unsignedInteger('min_order_amount')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('archived_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('reference', 30)->nullable()->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('status', 30)->index();
            $table->string('payment_plan', 20)->default('full');
            $table->string('payment_method', 40)->nullable();
            $table->char('currency', 3)->default('XOF');
            $table->unsignedBigInteger('subtotal_amount');
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedInteger('tax_rate_bp')->default(0);
            $table->unsignedBigInteger('tax_amount')->default(0);
            $table->unsignedBigInteger('total_amount');
            $table->unsignedBigInteger('paid_amount')->default(0);
            $table->unsignedBigInteger('refunded_amount')->default(0);
            $table->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
            $table->string('coupon_code', 40)->nullable();
            $table->json('billing');
            $table->timestamp('terms_accepted_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('purchasable_type', 40)->index();
            $table->string('purchasable_ulid', 26);
            $table->string('source', 60)->nullable();
            $table->string('title', 255);
            $table->unsignedBigInteger('unit_price');
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('subtotal_amount');
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('total_amount');
            $table->timestamp('access_revoked_at')->nullable();
            $table->timestamps();
            $table->index(['purchasable_type', 'purchasable_ulid']);
        });

        Schema::create('coupon_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('discount_amount');
            $table->timestamps();
            $table->index(['coupon_id', 'user_id']);
        });

        Schema::create('installments', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('sequence');
            $table->string('label', 60);
            $table->unsignedBigInteger('amount');
            $table->date('due_date')->index();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'sequence']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('reference', 40)->unique();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('installment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('driver', 40)->index();
            $table->string('method', 40);
            $table->string('provider_reference', 120)->nullable();
            $table->unsignedBigInteger('amount');
            $table->char('currency', 3)->default('XOF');
            $table->string('status', 30)->index();
            $table->string('phone', 30)->nullable();
            $table->string('failure_reason', 255)->nullable();
            $table->string('proof_path', 255)->nullable();
            $table->string('proof_original_name', 190)->nullable();
            $table->string('proof_mime', 80)->nullable();
            $table->unsignedInteger('proof_size')->nullable();
            $table->timestamp('proof_submitted_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note', 500)->nullable();
            $table->string('receipt_number', 30)->nullable()->unique();
            $table->json('meta')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });

        // Journal immuable des notifications reçues des prestataires (PAY-02, SEC-PAY-02).
        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            $table->string('driver', 40);
            $table->string('event_id', 120)->nullable();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference', 60)->nullable();
            $table->string('outcome', 20)->index();
            $table->string('message', 255)->nullable();
            $table->boolean('signature_valid')->default(false);
            $table->json('payload')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['driver', 'event_id']);
        });

        Schema::create('invoice_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('series', 20);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['series', 'year']);
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('reason', 500);
            $table->json('revoked_item_ids')->nullable();
            $table->string('driver_status', 30)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('number', 30)->unique();
            $table->string('series', 20);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('sequence');
            $table->string('type', 20)->index();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('refund_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->char('currency', 3)->default('XOF');
            $table->unsignedBigInteger('subtotal_amount');
            $table->unsignedInteger('tax_rate_bp')->default(0);
            $table->unsignedBigInteger('tax_amount');
            $table->unsignedBigInteger('total_amount');
            $table->json('lines');
            $table->json('billing');
            $table->json('seller');
            $table->string('notes', 500)->nullable();
            $table->timestamp('issued_at')->index();
            $table->timestamps();
            $table->unique(['series', 'year', 'sequence']);
        });
    }

    public function down(): void
    {
        foreach (['invoices', 'refunds', 'invoice_sequences', 'payment_events', 'payments', 'installments', 'coupon_redemptions', 'order_items', 'orders', 'coupons', 'cart_items', 'carts'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
