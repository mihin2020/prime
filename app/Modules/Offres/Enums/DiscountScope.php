<?php

declare(strict_types=1);

namespace App\Modules\Offres\Enums;

/** Portée d'une règle de remise (CPN-05). */
enum DiscountScope: string
{
    case Sector = 'sector';
    case Formula = 'formula';

    public function label(): string
    {
        return match ($this) {
            self::Sector => 'Secteur',
            self::Formula => 'Formule',
        };
    }
}
