<?php

declare(strict_types=1);

namespace App\Modules\Offres\Enums;

/** Mode de calcul du prix d'une formule (OFF-04). */
enum PricingMode: string
{
    case Flat = 'flat';
    case FlatWithOptions = 'flat_options';
    case PerParticipant = 'per_participant';
    case PerDay = 'per_day';
    case SumOfItems = 'sum_items';
    case Quote = 'quote';

    public function label(): string
    {
        return match ($this) {
            self::Flat => 'Forfait',
            self::FlatWithOptions => 'Forfait + options',
            self::PerParticipant => 'Par participant',
            self::PerDay => 'Par jour',
            self::SumOfItems => 'Somme des éléments',
            self::Quote => 'Sur devis',
        };
    }

    /** Les options cochées s'ajoutent au prix (le forfait simple et le devis les ignorent). */
    public function acceptsOptions(): bool
    {
        return ! in_array($this, [self::Flat, self::Quote], true);
    }

    /** @return array<int, array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $c) => ['value' => $c->value, 'label' => $c->label()], self::cases());
    }
}
