<?php

declare(strict_types=1);

use App\Modules\Offres\Models\DiscountRule;
use App\Modules\Offres\Support\FormulaPricing;

require_once __DIR__.'/Helpers.php';

beforeEach(fn () => $this->pricing = app(FormulaPricing::class));

it('calcule un forfait simple multiplié par le nombre d’établissements, options ignorées', function () {
    $option = offresItem(['base_price' => 90000]);
    $f = offresFormula(['pricing_mode' => 'flat', 'price' => 350000], [[$option, 'option']]);

    $r = $this->pricing->forFormula($f, [$option->slug], 4, 2);

    expect($r['subtotal'])->toBe(700000)->and($r['total'])->toBe(700000)->and($r['lines'])->toHaveCount(1);
});

it('calcule un forfait + options cochées (prix d’option prioritaire sur le prix de base)', function () {
    $a = offresItem(['base_price' => 200000]);
    $b = offresItem(['base_price' => 150000]);
    $c = offresItem(['base_price' => 999999]);
    $f = offresFormula(['pricing_mode' => 'flat_options', 'price' => 1400000], [[$a, 'option', 1, 180000], [$b, 'option', 2], [$c, 'option']]);

    $r = $this->pricing->forFormula($f, [$a->slug, $b->slug]);

    expect($r['subtotal'])->toBe(1400000 + 180000 + 300000);
});

it('calcule un prix par participant', function () {
    $f = offresFormula(['pricing_mode' => 'per_participant', 'price' => 100000, 'price_display' => 'exact']);

    expect($this->pricing->forFormula($f, [], 7)['total'])->toBe(700000);
});

it('calcule un prix par jour', function () {
    $f = offresFormula(['pricing_mode' => 'per_day', 'price' => 300000, 'billable_days' => 3]);

    expect($this->pricing->forFormula($f, [], 5, 2)['total'])->toBe(300000 * 3 * 2);
});

it('calcule la somme des éléments inclus selon leur unité', function () {
    $flat = offresItem(['base_price' => 250000, 'unit' => 'flat']);
    $perPerson = offresItem(['base_price' => 100000, 'unit' => 'participant']);
    $quote = offresItem(['base_price' => null, 'price_display' => 'quote']);
    $f = offresFormula(['pricing_mode' => 'sum_items', 'price' => null], [[$flat, 'included', 2], [$perPerson, 'included'], [$quote, 'included']]);

    $r = $this->pricing->forFormula($f, [], 4);

    expect($r['subtotal'])->toBe(500000 + 400000)
        ->and($r['has_quote_items'])->toBeTrue()
        ->and($f->priceLabel())->toBe('dès 600 000 FCFA');
});

it('ne chiffre pas une formule sur devis', function () {
    $f = offresFormula(['pricing_mode' => 'quote', 'price' => null, 'price_display' => 'quote']);

    $r = $this->pricing->forFormula($f, [], 10, 3);

    expect($r['is_quote'])->toBeTrue()->and($r['total'])->toBe(0)->and($f->priceLabel())->toBe('Sur devis');
});

it('applique la remise de volume du secteur dès 3 établissements, et seulement la meilleure règle', function () {
    $sector = offresSector();
    $f = offresFormula(['pricing_mode' => 'flat', 'price' => 350000], [], [$sector]);
    DiscountRule::query()->create(['name' => 'Volume', 'scope' => 'sector', 'offer_sector_id' => $sector->id, 'type' => 'volume', 'threshold' => 3, 'percent' => 10, 'is_active' => true]);
    DiscountRule::query()->create(['name' => 'Groupe', 'scope' => 'formula', 'offer_formula_id' => $f->id, 'type' => 'group', 'threshold' => 20, 'percent' => 5, 'is_active' => true]);
    DiscountRule::query()->create(['name' => 'Inactive', 'scope' => 'sector', 'offer_sector_id' => $sector->id, 'type' => 'volume', 'threshold' => 2, 'percent' => 50, 'is_active' => false]);

    expect($this->pricing->forFormula($f, [], 1, 2)['discount'])->toBeNull();

    $r = $this->pricing->forFormula($f, [], 25, 3);
    expect($r['subtotal'])->toBe(1050000)
        ->and($r['discount']['percent'])->toBe(10)
        ->and($r['discount']['amount'])->toBe(105000)
        ->and($r['total'])->toBe(945000);
});
