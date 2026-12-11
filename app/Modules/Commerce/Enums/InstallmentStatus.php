<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Enums;

enum InstallmentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'À payer',
            self::Paid => 'Payée',
            self::Cancelled => 'Annulée',
        };
    }
}
