<?php

declare(strict_types=1);

namespace App\Modules\Offres\Enums;

/** Type de remise automatique (CPN-05). */
enum DiscountType: string
{
    case Volume = 'volume';
    case Group = 'group';

    public function label(): string
    {
        return match ($this) {
            self::Volume => 'Remise par volume (établissements)',
            self::Group => 'Tarif de groupe (participants)',
        };
    }

    /** Libellé de la condition : « dès 3 établissements ». */
    public function condition(int $threshold): string
    {
        return match ($this) {
            self::Volume => "dès {$threshold} établissement".($threshold > 1 ? 's' : ''),
            self::Group => "dès {$threshold} participant".($threshold > 1 ? 's' : ''),
        };
    }

    /** @return array<int, array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $c) => ['value' => $c->value, 'label' => $c->label()], self::cases());
    }
}
