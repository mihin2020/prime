<?php

declare(strict_types=1);

use App\Modules\Offres\Database\Seeders\OffresDemoSeeder;
use App\Modules\Offres\Models\OfferItem;
use App\Modules\Offres\Models\Sector;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Helpers.php';

beforeEach(fn () => $this->withoutVite());

it('refuse l’administration des offres à un apprenant', function () {
    $student = userWithRole('student');

    $this->actingAs($student)->get(route('admin.offers.index'))->assertForbidden();
    $this->actingAs($student)->post(route('admin.offers.sectors.store'), ['name' => 'X', 'status' => 'draft'])->assertForbidden();
});

it('refuse la modification à un membre du personnel qui n’a que la consultation', function () {
    $staff = userWithRole('staff');
    $staff->givePermissionTo('offers.offer.view');

    $this->actingAs($staff)->get(route('admin.offers.index'))->assertOk();
    $this->actingAs($staff)->post(route('admin.offers.sectors.store'), ['name' => 'X', 'status' => 'draft'])->assertForbidden();
});

it('affiche les écrans d’administration et crée puis duplique un secteur', function () {
    $this->seed(OffresDemoSeeder::class);
    $admin = userWithRole('super-admin');
    $pharma = Sector::query()->where('slug', 'pharmacies-sante')->firstOrFail();

    $this->actingAs($admin)->get(route('admin.offers.index', ['secteur' => $pharma->ulid]))->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('Admin/Offres/Index')->has('formulas', 3));
    $this->actingAs($admin)->get(route('admin.offers.catalogue'))->assertOk();
    $this->actingAs($admin)->get(route('admin.offers.discounts'))->assertOk();

    $this->actingAs($admin)->post(route('admin.offers.sectors.store'), ['name' => 'Collectivités territoriales', 'status' => 'draft'])
        ->assertSessionHasNoErrors();
    expect(Sector::query()->where('slug', 'collectivites-territoriales')->exists())->toBeTrue();

    $this->actingAs($admin)->post(route('admin.offers.sectors.duplicate', $pharma))->assertRedirect();
    $copy = Sector::query()->where('name', 'Pharmacies et structures de santé (copie)')->withCount(['formulas', 'items'])->firstOrFail();
    expect($copy->formulas_count)->toBe(3)->and($copy->items_count)->toBe($pharma->items()->count());
});

it('purifie la description d’un élément du catalogue', function () {
    $this->actingAs(userWithRole('super-admin'))->post(route('admin.offers.items.store'), [
        'type' => 'coaching', 'title' => 'Coaching d’équipe', 'unit' => 'cycle', 'unit_quantity' => 1,
        'price_display' => 'quote', 'status' => 'draft', 'description' => '<p>Texte</p><script>alert(1)</script>',
    ])->assertSessionHasNoErrors();

    $item = OfferItem::query()->where('slug', 'coaching-dequipe')->firstOrFail();
    expect($item->description)->toContain('<p>Texte</p>')->not->toContain('script');
});
