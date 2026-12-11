<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Enums;

/** Type de remise (CPN-02). */
enum CouponType: string
{
    case Percent = 'percent';
    case Fixed = 'fixed';

    public function label(): string
    {
        return $this === self::Percent ? 'Pourcentage' : 'Montant fixe';
    }
}
