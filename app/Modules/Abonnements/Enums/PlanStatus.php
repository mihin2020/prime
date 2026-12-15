<?php

declare(strict_types=1);

namespace App\Modules\Abonnements\Enums;

enum PlanStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Active => 'Actif',
            self::Archived => 'Archivé',
        };
    }
}
