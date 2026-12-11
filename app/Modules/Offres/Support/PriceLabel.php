<?php

declare(strict_types=1);

namespace App\Modules\Offres\Support;

use App\Modules\Offres\Enums\PriceDisplay;

/** Libellés de prix affichés au public (OFF-05). Montants en FCFA entiers. */
final class PriceLabel
{
    public static function fcfa(int $amount): string
    {
        return number_format($amount, 0, ',', ' ').' FCFA';
    }

    /**
     * Libellé long : « À partir de 250 000 FCFA HT / jour », « 100 000 FCFA HT / participant » ou « Sur devis ».
     */
    public static function long(?int $price, PriceDisplay $display, string $suffix = ''): string
    {
        if ($price === null || $display === PriceDisplay::Quote) {
            return 'Sur devis';
        }
        $amount = self::fcfa($price).' HT'.$suffix;

        return $display === PriceDisplay::From ? 'À partir de '.$amount : $amount;
    }

    /**
     * Libellé court pour les cartes de formule : « dès 350 000 FCFA » ou « Sur devis ».
     */
    public static function short(?int $price, PriceDisplay $display, string $suffix = ''): string
    {
        if ($price === null || $display === PriceDisplay::Quote) {
            return 'Sur devis';
        }

        return ($display === PriceDisplay::From ? 'dès ' : '').self::fcfa($price).$suffix;
    }
}
