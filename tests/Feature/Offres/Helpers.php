<?php

declare(strict_types=1);

use App\Modules\Offres\Models\Formula;
use App\Modules\Offres\Models\OfferItem;
use App\Modules\Offres\Models\Sector;

/** Fabriques de test du module Offres (préfixe offres* pour éviter les collisions). */
function offresSector(array $attrs = []): Sector
{
    static $n = 0;
    $n++;

    return Sector::query()->create([
        'name' => 'Secteur test '.$n, 'slug' => 'secteur-test-'.$n.'-'.uniqid(), 'status' => 'published', 'position' => $n,
        ...$attrs,
    ]);
}

function offresItem(array $attrs = [], array $sectors = []): OfferItem
{
    static $n = 0;
    $n++;
    $item = OfferItem::query()->create([
        'type' => 'service', 'title' => 'Élément test '.$n, 'slug' => 'element-test-'.$n.'-'.uniqid(),
        'unit' => 'flat', 'unit_quantity' => 1, 'base_price' => 100000, 'price_display' => 'from', 'status' => 'published',
        ...$attrs,
    ]);
    if ($sectors) {
        $item->sectors()->sync(array_map(fn (Sector $s) => $s->id, $sectors));
    }

    return $item;
}

/**
 * @param  array<int, array{0: OfferItem, 1: string, 2?: int, 3?: int|null}>  $compose  [élément, inclus|option, quantité, prix option]
 */
function offresFormula(array $attrs = [], array $compose = [], array $sectors = []): Formula
{
    static $n = 0;
    $n++;
    $formula = Formula::query()->create([
        'name' => 'Formule test '.$n, 'slug' => 'formule-test-'.$n.'-'.uniqid(),
        'pricing_mode' => 'flat', 'price' => 500000, 'price_display' => 'from', 'status' => 'published',
        ...$attrs,
    ]);
    if ($sectors) {
        $formula->sectors()->sync(array_map(fn (Sector $s) => $s->id, $sectors));
    }
    foreach ($compose as $i => $c) {
        $formula->formulaItems()->create([
            'offer_item_id' => $c[0]->id, 'kind' => $c[1], 'quantity' => $c[2] ?? 1, 'option_price' => $c[3] ?? null, 'position' => $i,
        ]);
    }

    return $formula->fresh();
}
