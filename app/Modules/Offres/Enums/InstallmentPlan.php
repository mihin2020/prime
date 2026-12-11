<?php

declare(strict_types=1);

namespace App\Modules\Offres\Enums;

/** Échéanciers proposés pour une formule (OFF-06). */
enum InstallmentPlan: string
{
    case Full = 'full';
    case Half = 'half';
    case Three = 'three';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::Full => 'Paiement en 1 fois',
            self::Half => '50 % / 50 %',
            self::Three => 'Paiement en 3 fois',
            self::Custom => 'Échéancier personnalisé',
        };
    }

    /** @return array<int, array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $c) => ['value' => $c->value, 'label' => $c->label()], self::cases());
    }
}
