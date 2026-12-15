<?php

declare(strict_types=1);

namespace App\Modules\Metier\Enums;

enum DiagnosticStatus: string
{
    case Draft = 'draft';
    case Collecting = 'collecting';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Collecting => 'Collecte en cours',
            self::Completed => 'Terminé',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'c-mute',
            self::Collecting => 'c-warn',
            self::Completed => 'c-ok',
        };
    }
}
