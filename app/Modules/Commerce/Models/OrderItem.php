<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ligne de commande : titre et prix figés au moment de la commande. */
class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'purchasable_type', 'purchasable_ulid', 'source', 'title',
        'unit_price', 'quantity', 'subtotal_amount', 'discount_amount', 'total_amount',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'integer',
            'quantity' => 'integer',
            'subtotal_amount' => 'integer',
            'discount_amount' => 'integer',
            'total_amount' => 'integer',
            'access_revoked_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
