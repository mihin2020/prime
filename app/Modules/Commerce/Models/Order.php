<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Models\User;
use App\Modules\Commerce\Enums\OrderStatus;
use App\Modules\Commerce\Enums\PaymentPlan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Commande (ECO-02, ECO-04). Montants entiers en FCFA ; total TTC = sous-total − remise + taxe. */
class Order extends Model
{
    use HasPublicUlid;

    protected $fillable = [
        'user_id', 'status', 'payment_plan', 'payment_method', 'currency',
        'subtotal_amount', 'discount_amount', 'tax_rate_bp', 'tax_amount', 'total_amount',
        'coupon_id', 'coupon_code', 'billing', 'terms_accepted_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_plan' => PaymentPlan::class,
            'billing' => 'array',
            'subtotal_amount' => 'integer',
            'discount_amount' => 'integer',
            'tax_rate_bp' => 'integer',
            'tax_amount' => 'integer',
            'total_amount' => 'integer',
            'paid_amount' => 'integer',
            'refunded_amount' => 'integer',
            'terms_accepted_at' => 'datetime',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Order $order): void {
            // Référence de commande lisible (distincte du numéro de facture, qui doit rester continu).
            $order->forceFill(['reference' => 'CMD-'.$order->created_at->format('Y').'-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT)])->saveQuietly();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class)->orderBy('sequence');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->orderBy('id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class)->latest('id');
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function balanceDue(): int
    {
        return max(0, $this->total_amount - $this->paid_amount);
    }

    public function refundable(): int
    {
        return max(0, $this->paid_amount - $this->refunded_amount);
    }

    /**
     * Charge utile des événements OrderPaid / OrderRefunded.
     *
     * @return array<int, array{type: string, ulid: string, quantity: int, order_item_id: int}>
     */
    public function eventItems(?array $onlyIds = null): array
    {
        return $this->items
            ->when($onlyIds !== null, fn ($c) => $c->whereIn('id', $onlyIds))
            ->map(fn (OrderItem $i) => [
                'type' => $i->purchasable_type,
                'ulid' => $i->purchasable_ulid,
                'quantity' => $i->quantity,
                'order_item_id' => $i->id,
                'source' => $i->source,
            ])->values()->all();
    }
}
