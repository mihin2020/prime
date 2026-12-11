<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Enums;

/** Portée d'un coupon (CPN-01) : tout le panier ou certains types d'éléments vendables. */
enum CouponScope: string
{
    case Global = 'global';
    case Types = 'types';

    public function label(): string
    {
        return $this === self::Global ? 'Global' : 'Par type d’élément';
    }
}
