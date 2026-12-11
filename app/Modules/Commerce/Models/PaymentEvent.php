<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Journal immuable des webhooks reçus (SEC-PAY-02) : aucune mise à jour ni suppression. */
class PaymentEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['driver', 'event_id', 'payment_id', 'reference', 'outcome', 'message', 'signature_valid', 'payload', 'ip'];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'signature_valid' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Le journal des événements de paiement est immuable.'));
        static::deleting(fn () => throw new LogicException('Le journal des événements de paiement est immuable.'));
    }
}
