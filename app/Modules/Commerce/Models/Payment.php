<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Models\User;
use App\Modules\Commerce\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/** Tentative de paiement d'une échéance auprès d'un pilote (PAY-01). */
class Payment extends Model
{
    use HasPublicUlid;

    protected $fillable = [
        'order_id', 'installment_id', 'user_id', 'driver', 'method', 'amount', 'currency', 'status', 'phone',
    ];

    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'amount' => 'integer',
            'meta' => 'array',
            'proof_size' => 'integer',
            'proof_submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'confirmed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Payment $payment): void {
            // Référence transmise au prestataire et contrôlée au retour du webhook.
            $payment->reference ??= 'PAY-'.Str::upper(Str::random(16));
        });
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function installment(): BelongsTo
    {
        return $this->belongsTo(Installment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class)->where('type', '!=', 'credit_note');
    }
}
