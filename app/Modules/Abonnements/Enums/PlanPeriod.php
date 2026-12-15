<?php

declare(strict_types=1);

namespace App\Modules\Abonnements\Enums;

enum PlanPeriod: string
{
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case Annual = 'annual';

    public function months(): int
    {
        return match ($this) {
            self::Monthly => 1,
            self::Quarterly => 3,
            self::Annual => 12,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'mensuel',
            self::Quarterly => 'trimestriel',
            self::Annual => 'annuel',
        };
    }

    public function unit(): string
    {
        return match ($this) {
            self::Monthly => 'mois',
            self::Quarterly => 'trimestre',
            self::Annual => 'an',
        };
    }
}
