<?php

declare(strict_types=1);

namespace App\Modules\Metier\Enums;

enum SurveyStatus: string
{
    case Draft = 'draft';
    case Open = 'open';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Open => 'Ouverte',
            self::Closed => 'Clôturée',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'c-mute',
            self::Open => 'c-ok',
            self::Closed => 'c-info',
        };
    }
}
