<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Models\User;
use App\Modules\Commerce\Enums\InvoiceType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Facture, facture d'acompte ou de solde, avoir. Une pièce émise n'est jamais modifiée ni supprimée (INV-03). */
class Invoice extends Model
{
    use HasPublicUlid;

    protected $fillable = [
        'number', 'series', 'year', 'sequence', 'type', 'order_id', 'payment_id', 'refund_id', 'user_id', 'currency',
        'subtotal_amount', 'tax_rate_bp', 'tax_amount', 'total_amount', 'lines', 'billing', 'seller', 'notes', 'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => InvoiceType::class,
            'lines' => 'array',
            'billing' => 'array',
            'seller' => 'array',
            'subtotal_amount' => 'integer',
            'tax_rate_bp' => 'integer',
            'tax_amount' => 'integer',
            'total_amount' => 'integer',
            'issued_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Une facture émise ne peut pas être modifiée.'));
        static::deleting(fn () => throw new LogicException('Une facture émise ne peut pas être supprimée.'));
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function pdfPath(): string
    {
        return 'commerce/invoices/'.$this->year.'/'.$this->ulid.'.pdf';
    }

    public function fileName(): string
    {
        return $this->number.'.pdf';
    }
}
