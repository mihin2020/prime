<?php

declare(strict_types=1);

namespace App\Modules\Cours\Enums;

enum EnrollmentStatus: string
{
    case Active = 'active';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Cancelled => 'Annulée',
        };
    }
}
