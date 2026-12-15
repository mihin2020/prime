<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Enums;

enum PageStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Scheduled = 'scheduled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Published => 'Publiée',
            self::Scheduled => 'Programmée',
        };
    }
}
