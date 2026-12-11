<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Modules\Commerce\Enums\InstallmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Échéance datée d'une commande (PAY-04). */
class Installment extends Model
{
    use HasPublicUlid;

    protected $fillable = ['order_id', 'sequence', 'label', 'amount', 'due_date', 'status'];

    protected function casts(): array
    {
        return [
            'status' => InstallmentStatus::class,
            'amount' => 'integer',
            'sequence' => 'integer',
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'reminded_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isOverdue(): bool
    {
        return $this->status === InstallmentStatus::Pending && $this->due_date->lt(today());
    }
}
