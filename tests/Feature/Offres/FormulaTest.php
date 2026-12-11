<?php

declare(strict_types=1);

use App\Core\Contracts\PurchasableResolver;
use App\Modules\Offres\Models\Formula;
use App\Modules\Offres\Models\FormulaVersion;

require_once __DIR__.'/Helpers.php';

beforeEach(fn () => $this->withoutVite());

it('n’autorise pas l’achat en ligne d’une formule sur devis ou « à partir de »', function () {
    $quote = offresFormula(['pricing_mode' => 'quote', 'price' => null, 'price_display' => 'quote']);
    $from = offresFormula(['pricing_mode' => 'flat', 'price' => 350000, 'price_display' => 'from']);
    $options = offresFormula(['pricing_mode' => 'flat_options', 'price' => 350000, 'price_display' => 'exact']);

    foreach ([$quote, $from, $options] as $f) {
        expect($f->isPurchasable())->toBeFalse()->and($f->purchaseBlockReason())->toBe('Sur devis');
    }
});

it('rend achetable une formule au forfait ou par participant à prix exact, via le résolveur', function () {
    $f = offresFormula(['pricing_mode' => 'per_participant', 'price' => 100000, 'price_display' => 'exact']);

    $found = app(PurchasableResolver::class)->find('formula', $f->ulid);

    expect($found)->not->toBeNull()
        ->and($found->isPurchasable())->toBeTrue()
        ->and($found->purchasablePrice())->toBe(100000)
        ->and($found->purchasableType())->toBe('formula');
});

it('enregistre une version à chaque modification de la formule ou de sa composition', function () {
    $sector = offresSector();
    $item = offresItem();
    $f = offresFormula(['pricing_mode' => 'flat', 'price' => 350000], [], [$sector]);
    $admin = userWithRole('super-admin');

    $payload = [
        'name' => $f->name, 'pricing_mode' => 'flat', 'price' => 400000, 'price_display' => 'from',
        'status' => 'published', 'sectors' => [$sector->ulid], 'installments' => ['full', 'half'],
    ];
    $this->actingAs($admin)->put(route('admin.offers.formulas.update', $f), $payload)->assertSessionHasNoErrors();
    expect(FormulaVersion::query()->where('offer_formula_id', $f->id)->count())->toBe(1);

    // Rien n'a changé : pas de nouvelle version.
    $this->actingAs($admin)->put(route('admin.offers.formulas.update', $f), $payload);
    expect(FormulaVersion::query()->where('offer_formula_id', $f->id)->count())->toBe(1);

    $this->actingAs($admin)->post(route('admin.offers.formulas.items.store', $f), ['item' => $item->ulid, 'kind' => 'option', 'option_price' => 90000, 'quantity' => 1])
        ->assertSessionHasNoErrors();

    $versions = FormulaVersion::query()->where('offer_formula_id', $f->id)->orderBy('version')->get();
    expect($versions)->toHaveCount(2)
        ->and($versions[0]->snapshot['formula']['price'])->toBe(400000)
        ->and($versions[1]->version)->toBe(2)
        ->and($versions[1]->snapshot['items'][0]['option_price'])->toBe(90000);
});

it('duplique une formule en brouillon avec sa composition', function () {
    $sector = offresSector();
    $item = offresItem();
    $f = offresFormula([], [[$item, 'included', 2]], [$sector]);

    $this->actingAs(userWithRole('super-admin'))->post(route('admin.offers.formulas.duplicate', $f))->assertRedirect();

    $copy = Formula::query()->where('name', $f->name.' (copie)')->with('formulaItems')->firstOrFail();
    expect($copy->status->value)->toBe('draft')->and($copy->formulaItems)->toHaveCount(1)->and($copy->formulaItems[0]->quantity)->toBe(2);
});
