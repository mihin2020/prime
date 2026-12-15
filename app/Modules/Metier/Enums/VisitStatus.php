<?php

declare(strict_types=1);

namespace App\Modules\Metier\Enums;

enum VisitStatus: string
{
    case Planned = 'planned';
    case Draft = 'draft';
    case Submitted = 'submitted';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Planifiée',
            self::Draft => 'Brouillon',
            self::Submitted => 'Saisie terminée',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Planned => 'c-info',
            self::Draft => 'c-warn',
            self::Submitted => 'c-ok',
        };
    }
}
