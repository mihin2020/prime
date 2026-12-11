<?php

declare(strict_types=1);

namespace App\Modules\Offres\Support;

use App\Modules\Offres\Enums\FormulaItemKind;
use App\Modules\Offres\Models\Formula;
use App\Modules\Offres\Models\FormulaItem;
use App\Modules\Offres\Models\OfferItem;
use App\Modules\Offres\Models\Sector;
use Illuminate\Support\Facades\Route;

/**
 * Mise en forme des secteurs, éléments et formules pour les pages publiques
 * et les flux du site. Les relations doivent être chargées au préalable.
 */
final class OfferPresenter
{
    /** @return array<string, mixed> */
    public static function sector(Sector $sector): array
    {
        return [
            'ulid' => $sector->ulid,
            'name' => $sector->name,
            'slug' => $sector->slug,
            'description' => $sector->description,
            'icon' => $sector->icon,
            'image' => $sector->image,
            'url' => Route::has('secteurs.show') ? route('secteurs.show', $sector->slug) : null,
        ];
    }

    /** Carte de service (liste /services, flux services.featured). @return array<string, mixed> */
    public static function itemCard(OfferItem $item): array
    {
        $sector = $item->relationLoaded('sectors') ? $item->sectors->first() : null;

        return [
            'ulid' => $item->ulid,
            'title' => $item->title,
            'slug' => $item->slug,
            'type' => $item->type->value,
            'type_label' => $item->type->label(),
            'summary' => $item->summary,
            'format' => $item->format,
            'deliverable' => $item->deliverable,
            'price_label' => $item->priceLabel(),
            'sector' => $sector?->name,
            'sectors' => $item->relationLoaded('sectors') ? $item->sectors->pluck('slug')->values()->all() : [],
            'url' => Route::has('services.show') ? route('services.show', $item->slug) : null,
        ];
    }

    /** Formule détaillée (page /offres, page secteur). @return array<string, mixed> */
    public static function formula(Formula $formula): array
    {
        $items = $formula->formulaItems;
        $included = $items->filter(fn (FormulaItem $fi) => $fi->kind === FormulaItemKind::Included);
        $options = $items->filter(fn (FormulaItem $fi) => $fi->kind === FormulaItemKind::Option);

        return [
            'ulid' => $formula->ulid,
            'name' => $formula->name,
            'slug' => $formula->slug,
            'audience' => $formula->audience,
            'duration' => $formula->duration,
            'description' => $formula->description,
            'badge' => $formula->badge,
            'is_featured' => $formula->is_featured,
            'pricing_mode' => $formula->pricing_mode->value,
            'pricing_mode_label' => $formula->pricing_mode->label(),
            'is_quote' => $formula->isQuoteOnly(),
            'price_prefix' => $formula->isQuoteOnly() ? 'Tarif' : ($formula->price_display->value === 'from' ? 'à partir de' : $formula->pricing_mode->label()),
            'price_amount_label' => $formula->isQuoteOnly() ? 'Sur devis' : PriceLabel::fcfa((int) $formula->displayPrice()).$formula->priceSuffix(),
            'price_label' => $formula->priceLabel(),
            'show_details' => $formula->show_details,
            'included' => $formula->show_details ? $included->map(fn (FormulaItem $fi) => self::formulaLine($fi))->values()->all() : [],
            'options' => $formula->show_details ? $options->map(fn (FormulaItem $fi) => self::formulaLine($fi))->values()->all() : [],
            'installments' => $formula->installmentLabels(),
            'conditions' => $formula->conditions,
            'sectors' => $formula->relationLoaded('sectors') ? $formula->sectors->pluck('slug')->values()->all() : [],
        ];
    }

    /** @return array<string, mixed> */
    public static function formulaLine(FormulaItem $fi): array
    {
        $price = $fi->unitPrice();

        return [
            'slug' => $fi->item->slug,
            'title' => $fi->item->title,
            'quantity' => $fi->quantity,
            'type_label' => $fi->item->type->label(),
            'price_label' => $price === null ? 'Sur devis' : PriceLabel::fcfa($price).' HT'.$fi->item->unitSuffix(),
            'url' => $fi->item->status->value === 'published' && Route::has('services.show') ? route('services.show', $fi->item->slug) : null,
        ];
    }
}
