<?php

declare(strict_types=1);

namespace App\Modules\Crm\Enums;

/** Statut d'une mission d'accompagnement. */
enum MissionStatus: string
{
    case Planned = 'planned';
    case InProgress = 'in_progress';
    case Done = 'done';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Planifiée',
            self::InProgress => 'En cours',
            self::Done => 'Terminée',
            self::Cancelled => 'Annulée',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Planned => 'c-info',
            self::InProgress => 'c-warn',
            self::Done => 'c-ok',
            self::Cancelled => 'c-mute',
        };
    }
}
