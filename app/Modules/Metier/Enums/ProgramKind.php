<?php

declare(strict_types=1);

namespace App\Modules\Metier\Enums;

enum ProgramKind: string
{
    case Individual = 'individual';
    case Leadership = 'leadership';

    public function label(): string
    {
        return match ($this) {
            self::Individual => 'Coaching individuel',
            self::Leadership => 'Programme Leadership',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Individual => 'c-info',
            self::Leadership => 'c-gold',
        };
    }
}
