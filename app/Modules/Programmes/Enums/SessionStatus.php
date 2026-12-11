<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Enums;

/** Statut d'une séance générée. « Reportée » = déplacée à une nouvelle date, toujours à tenir. */
enum SessionStatus: string
{
    case Scheduled = 'scheduled';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Postponed = 'postponed';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Planifiée',
            self::Completed => 'Terminée',
            self::Cancelled => 'Annulée',
            self::Postponed => 'Reportée',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Scheduled => 'c-info',
            self::Completed => 'c-ok',
            self::Cancelled => 'c-err',
            self::Postponed => 'c-warn',
        };
    }
}
