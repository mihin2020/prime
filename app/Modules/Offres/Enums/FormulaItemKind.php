<?php

declare(strict_types=1);

namespace App\Modules\Offres\Enums;

/** Place d'un élément dans une formule (OFF-03). */
enum FormulaItemKind: string
{
    case Included = 'included';
    case Option = 'option';

    public function label(): string
    {
        return match ($this) {
            self::Included => 'Inclus',
            self::Option => 'Option',
        };
    }
}
