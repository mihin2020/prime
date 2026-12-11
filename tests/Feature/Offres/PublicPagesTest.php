<?php

declare(strict_types=1);

use App\Core\Contracts\PublicFeeds;
use App\Core\Modules\ModuleRegistry;
use App\Modules\Offres\Database\Seeders\OffresDemoSeeder;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Helpers.php';

beforeEach(fn () => $this->withoutVite());

beforeEach(fn () => $this->seed(OffresDemoSeeder::class));

it('affiche les pages publiques du module', function () {
    $this->get(route('services.index'))->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('Public/Services/Index')->has('services', 13));
    $this->get(route('services.index', ['secteur' => 'mutuelles-sociales', 'type' => 'diagnostic']))->assertOk()
        ->assertInertia(fn (Assert $p) => $p->has('services', 1)->where('services.0.price_label', 'Sur devis'));
    $this->get(route('services.show', 'diagnostic-pharmacie-360'))->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('Public/Services/Show')->where('service.price_label', 'À partir de 250 000 FCFA HT'));
    $this->get(route('offres.index'))->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('Public/Offres/Index')->has('sectors'));
    $this->get(route('secteurs.show', 'pharmacies-sante'))->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('Public/Secteurs/Show')->has('formulas', 3));
});

it('masque un brouillon au public mais le montre en prévisualisation au personnel', function () {
    $draft = offresItem(['status' => 'draft']);

    $this->get(route('services.show', $draft->slug))->assertNotFound();
    $this->actingAs(userWithRole('super-admin'))->get(route('services.show', $draft->slug))->assertOk();
});

it('calcule l’estimation du simulateur côté serveur en ignorant tout prix envoyé', function () {
    $response = $this->postJson(route('offres.simulate'), [
        'formula' => 'pharmacies-essentiel',
        'items' => ['pharmacie-protection-sociale-amu'],
        'participants' => 8,
        'establishments' => 3,
        'price' => 1,
        'total' => 1,
        'unit_price' => 1,
        'discount' => 99,
    ])->assertOk();

    // (1 400 000 + option AMU 280 000) × 3 établissements = 5 040 000 ; remise 10 % = 504 000.
    expect($response->json('subtotal'))->toBe(5040000)
        ->and($response->json('discount.amount'))->toBe(504000)
        ->and($response->json('total'))->toBe(4536000);
});

it('estime une sélection à la carte et refuse des quantités invalides', function () {
    $this->postJson(route('offres.simulate'), ['items' => ['diagnostic-pharmacie-360', 'formation-en-ligne-accueil-patient'], 'participants' => 5, 'sector' => 'pharmacies-sante'])
        ->assertOk()->assertJsonPath('total', 250000 + 500000);

    $this->postJson(route('offres.simulate'), ['participants' => 0])->assertUnprocessable();
});

it('alimente les flux publics du site', function () {
    $feeds = app(PublicFeeds::class);

    expect($feeds->get('sectors.all', 10))->toHaveCount(5)
        ->and(collect($feeds->get('formulas.featured', 10))->firstWhere('name', 'Essentiel')['price_label'])->toBe('dès 1 400 000 FCFA')
        ->and($feeds->get('services.featured', 10))->not->toBeEmpty();
});

it('répond 404 et ne fournit plus de flux quand le module est désactivé', function () {
    app(ModuleRegistry::class)->disable('offres');

    $this->get('/services')->assertNotFound();
    $this->get('/offres')->assertNotFound();
    $this->postJson('/offres/simulateur', [])->assertNotFound();
    expect(app(PublicFeeds::class)->get('sectors.all'))->toBe([]);
});
