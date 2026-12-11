<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Enums;

/** Statuts de commande (ECO-04). */
enum OrderStatus: string
{
    case Pending = 'pending';
    case AwaitingProof = 'awaiting_proof';
    case Paid = 'paid';
    case PartiallyPaid = 'partially_paid';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';
    case PartiallyRefunded = 'partially_refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::AwaitingProof => 'En attente de preuve',
            self::Paid => 'Payée',
            self::PartiallyPaid => 'Partiellement payée',
            self::Failed => 'Échouée',
            self::Cancelled => 'Annulée',
            self::Refunded => 'Remboursée',
            self::PartiallyRefunded => 'Partiellement remboursée',
        };
    }

    /** Couleur de pastille (classes chip de la maquette). */
    public function tone(): string
    {
        return match ($this) {
            self::Paid => 'ok',
            self::PartiallyPaid, self::AwaitingProof => 'warn',
            self::Pending, self::Refunded, self::PartiallyRefunded => 'info',
            self::Failed => 'err',
            self::Cancelled => 'mute',
        };
    }

    /** Une échéance peut encore être réglée. */
    public function acceptsPayment(): bool
    {
        return in_array($this, [self::Pending, self::AwaitingProof, self::PartiallyPaid, self::Failed], true);
    }

    /** @return array<int, array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $c) => ['value' => $c->value, 'label' => $c->label()], self::cases());
    }
}
