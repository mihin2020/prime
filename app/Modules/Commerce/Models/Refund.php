<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Remboursement total ou partiel (ECO-06). */
class Refund extends Model
{
    use HasPublicUlid;

    protected $fillable = ['order_id', 'payment_id', 'amount', 'reason', 'revoked_item_ids', 'driver_status', 'created_by'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'revoked_item_ids' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
