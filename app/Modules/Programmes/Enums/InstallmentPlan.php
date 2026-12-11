<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Enums;

/** Échéanciers proposés pour une cohorte (COH-11). */
enum InstallmentPlan: string
{
    case Full = 'full';
    case Half = 'half';
    case Three = 'three';

    public function label(): string
    {
        return match ($this) {
            self::Full => 'En une fois',
            self::Half => 'En deux fois',
            self::Three => 'En trois fois',
        };
    }

    public function parts(): int
    {
        return match ($this) {
            self::Full => 1,
            self::Half => 2,
            self::Three => 3,
        };
    }
}
