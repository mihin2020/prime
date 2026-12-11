<?php

declare(strict_types=1);

namespace App\Modules\Offres\Enums;

/** Unité de facturation d'un élément (OFF-02). */
enum OfferUnit: string
{
    case Participant = 'participant';
    case Day = 'day';
    case Session = 'session';
    case Visit = 'visit';
    case Flat = 'flat';
    case Cycle = 'cycle';

    public function label(): string
    {
        return match ($this) {
            self::Participant => 'Participant',
            self::Day => 'Jour',
            self::Session => 'Séance',
            self::Visit => 'Visite',
            self::Flat => 'Forfait',
            self::Cycle => 'Cycle',
        };
    }

    /** Suffixe de prix : « / jour », « / 3 visites »… (vide pour un forfait). */
    public function suffix(int $quantity = 1): string
    {
        $singular = match ($this) {
            self::Participant => 'participant',
            self::Day => 'jour',
            self::Session => 'séance',
            self::Visit => 'visite',
            self::Cycle => 'cycle',
            self::Flat => '',
        };
        if ($singular === '') {
            return '';
        }
        if ($quantity > 1) {
            $plural = $this === self::Day ? 'jours' : $singular.'s';

            return " / {$quantity} {$plural}";
        }

        return " / {$singular}";
    }

    /** @return array<int, array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $c) => ['value' => $c->value, 'label' => $c->label()], self::cases());
    }
}
