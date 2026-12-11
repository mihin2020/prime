<?php

require_once __DIR__.'/helpers.php';

use App\Core\Modules\ModuleRegistry;
use App\Core\Settings\SettingsRepository;
use App\Modules\Site\Database\Seeders\SiteDemoSeeder;
use Inertia\Testing\AssertableInertia as Assert;

it('rend chacun des cinq accueils selon le paramètre active_home', function (string $variant, string $component) {
    app(SettingsRepository::class)->set('active_home', $variant);

    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component($component)
        ->where('variant', $variant)
        ->where('preview', null)
        ->has('feeds.programmes')->has('feeds.cohorts')->has('feeds.sectors')->has('feeds.formulas')->has('feeds.services')
        ->has('testimonials')->has('posts')->has('faqs')->has('figures'));
})->with([
    ['institutionnel', 'Public/Home/Institutionnel'],
    ['elearning', 'Public/Home/Elearning'],
    ['digital', 'Public/Home/Digital'],
    ['academie', 'Public/Home/Academie'],
    ['chaleureux', 'Public/Home/Chaleureux'],
]);

it('affiche l’accueil Institutionnel si la valeur du paramètre est inconnue', function () {
    app(SettingsRepository::class)->set('active_home', 'inexistant');
    $this->get('/')->assertInertia(fn (Assert $page) => $page->component('Public/Home/Institutionnel'));
});

it('alimente l’accueil avec les contenus du module (témoignages, articles, chiffres renseignés)', function () {
    $this->seed(SiteDemoSeeder::class);

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->has('testimonials', 6)
        ->has('posts', 3)
        ->has('figures', 2) // les deux chiffres « à compléter » restent masqués
        ->where('figures.0.value', '17'));
});

it('permet à un super-administrateur de changer l’accueil actif', function () {
    $admin = userWithRole('super-admin');

    $this->actingAs($admin)->put(route('admin.pages.home.update'), ['variant' => 'chaleureux'])->assertSessionHasNoErrors()->assertRedirect();
    expect(app(SettingsRepository::class)->get('active_home'))->toBe('chaleureux');

    $this->get('/')->assertInertia(fn (Assert $page) => $page->component('Public/Home/Chaleureux'));

    $this->actingAs($admin)->put(route('admin.pages.home.update'), ['variant' => 'n-importe-quoi'])->assertSessionHasErrors('variant');
});

it('refuse le changement d’accueil à un membre du personnel sans permission de gestion', function () {
    $this->actingAs(userWithRole('staff'))->put(route('admin.pages.home.update'), ['variant' => 'digital'])->assertForbidden();
});

it('permet au personnel de prévisualiser chaque modèle sans l’activer', function () {
    $before = app(SettingsRepository::class)->get('active_home');

    $this->actingAs(userWithRole('super-admin'))
        ->get(route('site.home.preview', 'academie'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Public/Home/Academie')->where('preview.label', 'Académie'));

    expect(app(SettingsRepository::class)->get('active_home'))->toBe($before);

    $this->actingAs(userWithRole('staff'))->get(route('site.home.preview', 'digital'))->assertOk();
    $this->actingAs(userWithRole('super-admin'))->get('/apercu/accueil/inconnu')->assertNotFound();
});

it('refuse l’aperçu à un apprenant et aux visiteurs', function () {
    $this->get(route('site.home.preview', 'digital'))->assertRedirect(route('login'));
    $this->actingAs(userWithRole('student'))->get(route('site.home.preview', 'digital'))->assertForbidden();
});

it('garde un accueil minimal et renvoie 404 sur les autres pages quand le module est désactivé', function () {
    app(ModuleRegistry::class)->disable('site');

    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Public/Home'));
    foreach (['/a-propos', '/contact', '/devis', '/faq', '/blog', '/mentions-legales', '/cookies'] as $url) {
        $this->get($url)->assertNotFound();
    }
    $this->post('/contact', [])->assertNotFound();
    $this->actingAs(userWithRole('super-admin'))->get('/admin/contenus')->assertNotFound();
});
