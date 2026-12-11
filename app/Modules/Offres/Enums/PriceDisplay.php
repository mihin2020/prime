<?php

declare(strict_types=1);

namespace App\Modules\Offres\Enums;

/** Affichage public du prix (OFF-05). */
enum PriceDisplay: string
{
    case Exact = 'exact';
    case From = 'from';
    case Quote = 'quote';

    public function label(): string
    {
        return match ($this) {
            self::Exact => 'Prix exact',
            self::From => '« À partir de »',
            self::Quote => '« Sur devis »',
        };
    }

    /** @return array<int, array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $c) => ['value' => $c->value, 'label' => $c->label()], self::cases());
    }
}
