<?php

declare(strict_types=1);

namespace App\Modules\Abonnements\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Règlement d'une période d'abonnement (une ligne de commande Commerce). */
class SubscriptionPayment extends Model
{
    protected $fillable = ['subscription_id', 'order_id', 'order_ulid', 'order_item_id', 'amount', 'kind', 'period_start', 'period_end', 'refunded_at'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'period_start' => 'datetime', 'period_end' => 'datetime', 'refunded_at' => 'datetime'];
    }

    /** @return BelongsTo<Subscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }
}
