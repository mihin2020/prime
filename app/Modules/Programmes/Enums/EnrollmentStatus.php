<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Enums;

enum EnrollmentStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::Active => 'Actif',
            self::Cancelled => 'Annulé',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'c-warn',
            self::Active => 'c-ok',
            self::Cancelled => 'c-mute',
        };
    }
}
