<?php

use App\Core\Modules\ModuleRegistry;
use App\Models\User;
use App\Modules\Constructeur\Enums\PageStatus;
use App\Modules\Constructeur\Models\Form;
use App\Modules\Constructeur\Models\FormSubmission;
use App\Modules\Constructeur\Models\Media;
use App\Modules\Constructeur\Models\Page;
use App\Modules\Constructeur\Models\Redirect;
use App\Modules\Constructeur\Notifications\FormSubmissionReceived;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

function builderStaff(array $extra = []): User
{
    $u = userWithRole('staff');
    $u->givePermissionTo(['builder.page.view', 'builder.page.manage', 'builder.page.publish', 'builder.form.manage', 'builder.media.manage', 'builder.menu.manage', ...$extra]);

    return $u;
}

function builderPage(array $attrs = []): Page
{
    return Page::query()->create($attrs + [
        'title' => 'Page test', 'slug' => 'page-test', 'status' => PageStatus::Draft,
        'blocks' => [['id' => 'a1', 'type' => 'heading', 'props' => ['title' => 'Titre en ligne'], 'style' => [], 'children' => []]],
    ]);
}

function builderForm(array $attrs = []): Form
{
    return Form::query()->create($attrs + [
        'name' => 'Contact test', 'notify_email' => 'equipe@prime.test',
        'fields' => [
            ['key' => 'f1', 'label' => 'Nom', 'type' => 'text', 'required' => true, 'help' => null, 'options' => []],
            ['key' => 'f2', 'label' => 'E-mail', 'type' => 'email', 'required' => true, 'help' => null, 'options' => []],
            ['key' => 'f3', 'label' => 'Consentement', 'type' => 'consent', 'required' => true, 'help' => null, 'options' => []],
        ],
    ]);
}

function builderSpam(array $d, float $age = 10): array
{
    return $d + ['website' => '', '_t' => Crypt::encryptString((string) (microtime(true) - $age))];
}

function builderBlock(string $type, array $props = [], array $style = []): array
{
    return ['id' => 'b'.random_int(100, 999), 'type' => $type, 'props' => $props, 'style' => $style, 'children' => []];
}

// ---------- Assainissement ----------

it('rejette un type de bloc inconnu', function () {
    $page = builderPage();
    $this->actingAs(builderStaff())->put(route('admin.builder.pages.update', $page), ['autosave' => 1, 'blocks' => [builderBlock('script')]])
        ->assertSessionHasErrors('blocks');
    expect($page->fresh()->draft_blocks)->toBeNull();
});

it('rejette une propriété interdite', function () {
    $page = builderPage();
    $this->actingAs(builderStaff())->put(route('admin.builder.pages.update', $page), ['autosave' => 1, 'blocks' => [builderBlock('heading', ['title' => 'Ok', 'onclick' => 'alert(1)'])]])
        ->assertSessionHasErrors('blocks');
});

it('purifie le HTML et neutralise les URLs javascript', function () {
    $page = builderPage();
    $blocks = [
        builderBlock('text', ['html' => '<p>Bonjour</p><script>alert(1)</script><a href="javascript:alert(2)">x</a><img src=x onerror=alert(3)>']),
        builderBlock('cta', ['title' => 'T', 'label' => 'Go', 'url' => 'javascript:alert(1)']),
        builderBlock('cta', ['title' => 'T', 'label' => 'Go', 'url' => " jav\tascript:alert(1)"]),
        builderBlock('cta', ['title' => 'T', 'label' => 'Go', 'url' => '//evil.example/x']),
        builderBlock('cta', ['title' => 'T', 'label' => 'Go', 'url' => '/contact']),
    ];
    $this->actingAs(builderStaff())->put(route('admin.builder.pages.update', $page), ['autosave' => 1, 'blocks' => $blocks])->assertSessionHasNoErrors();
    $saved = $page->fresh()->draft_blocks;
    expect($saved[0]['props']['html'])->toContain('Bonjour')->not->toContain('<script')->not->toContain('javascript:')->not->toContain('onerror')
        ->and($saved[1]['props']['url'])->toBe('')
        ->and($saved[2]['props']['url'])->toBe('')
        ->and($saved[3]['props']['url'])->toBe('')
        ->and($saved[4]['props']['url'])->toBe('/contact');
});

it('convertit une vidéo YouTube en intégration nocookie et rejette les autres hôtes', function () {
    $page = builderPage();
    $blocks = [builderBlock('video', ['url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']), builderBlock('video', ['url' => 'https://evil.example/watch?v=dQw4w9WgXcQ', 'embed' => 'https://evil.example'])];
    $this->actingAs(builderStaff())->put(route('admin.builder.pages.update', $page), ['autosave' => 1, 'blocks' => $blocks])->assertSessionHasNoErrors();
    $saved = $page->fresh()->draft_blocks;
    expect($saved[0]['props']['embed'])->toBe('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ')->and($saved[1]['props']['embed'])->toBe('');
});

it('réserve le bloc HTML personnalisé au super-administrateur', function () {
    $page = builderPage();
    $block = builderBlock('html', ['code' => '<div class="x">Carte</div><script>alert(1)</script>']);

    $this->actingAs(builderStaff())->put(route('admin.builder.pages.update', $page), ['autosave' => 1, 'blocks' => [$block]])->assertSessionHasErrors('blocks');

    $admin = userWithRole('super-admin');
    $this->actingAs($admin)->put(route('admin.builder.pages.update', $page), ['autosave' => 1, 'blocks' => [$block]])->assertSessionHasNoErrors();
    expect($page->fresh()->draft_blocks[0]['props']['code'])->not->toContain('<script');

    // Un éditeur peut ensuite conserver (sans le modifier) un bloc HTML déjà enregistré.
    $kept = $page->fresh()->draft_blocks;
    $this->actingAs(builderStaff())->put(route('admin.builder.pages.update', $page), ['autosave' => 1, 'blocks' => $kept])->assertSessionHasNoErrors();
});

// ---------- Publication, aperçu, versions ----------

it('masque un brouillon au public et le montre en aperçu signé', function () {
    $page = builderPage();
    $this->get(route('builder.page', 'page-test'))->assertNotFound();

    $this->get(URL::temporarySignedRoute('builder.preview', now()->addHour(), ['page' => $page->ulid]))
        ->assertOk()->assertInertia(fn (Assert $p) => $p->component('Public/Constructeur/Page')->where('preview', true));
    $this->get(route('builder.preview', ['page' => $page->ulid]))->assertForbidden();
});

it('sert une page publiée avec son SEO et les balises Open Graph', function () {
    $page = builderPage(['status' => PageStatus::Published, 'seo_title' => 'Titre SEO', 'seo_description' => 'Description SEO']);
    $this->get(route('builder.page', 'page-test'))->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('Public/Constructeur/Page')->where('page.canonical', route('builder.page', 'page-test'))->where('preview', false))
        ->assertSee('og:title', false)->assertSee('Titre SEO', false);
});

it('publie une page programmée seulement après l’heure prévue', function () {
    builderPage(['status' => PageStatus::Scheduled, 'publish_at' => now()->addDay()]);
    $this->get(route('builder.page', 'page-test'))->assertNotFound();
    Page::query()->update(['publish_at' => now()->subMinute()]);
    $this->get(route('builder.page', 'page-test'))->assertOk();
});

it('enregistre une version à chaque enregistrement, restaure et publie', function () {
    $page = builderPage();
    $staff = builderStaff();
    $b1 = [builderBlock('heading', ['title' => 'Version un'])];
    $b2 = [builderBlock('heading', ['title' => 'Version deux'])];
    $meta = ['title' => 'Page test', 'slug' => 'page-test'];

    $this->actingAs($staff)->put(route('admin.builder.pages.update', $page), $meta + ['blocks' => $b1])->assertSessionHasNoErrors();
    $this->actingAs($staff)->put(route('admin.builder.pages.update', $page), $meta + ['blocks' => $b2])->assertSessionHasNoErrors();
    expect($page->versions()->count())->toBe(2);

    // L'enregistrement automatique ne crée pas de version.
    $this->actingAs($staff)->put(route('admin.builder.pages.update', $page), ['autosave' => 1, 'blocks' => $b2])->assertSessionHasNoErrors();
    expect($page->versions()->count())->toBe(2);

    $this->actingAs($staff)->post(route('admin.builder.pages.restore', [$page, 1]))->assertSessionHas('success');
    expect($page->fresh()->draft_blocks[0]['props']['title'])->toBe('Version un')->and($page->versions()->count())->toBe(3);

    $this->actingAs($staff)->post(route('admin.builder.pages.publish', $page))->assertSessionHas('success');
    $this->get(route('builder.page', 'page-test'))->assertOk()->assertInertia(fn (Assert $p) => $p->where('blocks.0.props.title', 'Version un'));

    $this->actingAs($staff)->post(route('admin.builder.pages.unpublish', $page));
    $this->get(route('builder.page', 'page-test'))->assertNotFound();
});

it('limite la publication à la permission dédiée', function () {
    $page = builderPage();
    $editor = userWithRole('staff');
    $editor->givePermissionTo(['builder.page.view', 'builder.page.manage']);
    $this->actingAs($editor)->post(route('admin.builder.pages.publish', $page))->assertForbidden();
});

it('interdit l’éditeur à un apprenant et à un visiteur', function () {
    $page = builderPage();
    $this->actingAs(userWithRole('student'))->get(route('admin.builder.pages.edit', $page))->assertForbidden();
    auth()->logout();
    $this->get(route('admin.builder.pages.edit', $page))->assertRedirect();
});

it('affiche l’éditeur avec ses données au personnel autorisé', function () {
    $page = builderPage();
    $this->actingAs(builderStaff())->get(route('admin.builder.pages.edit', $page))->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('Admin/Constructeur/Pages/Edit')->has('versions')->has('forms')->where('canHtml', false));
});

// ---------- Formulaires ----------

it('enregistre une réponse valide, notifie et protège contre les robots', function () {
    Notification::fake();
    $form = builderForm();
    $ok = builderSpam(['fields' => ['f1' => 'Awa Traoré', 'f2' => 'awa@example.bf', 'f3' => '1']]);

    $this->post(route('builder.form.submit', $form), $ok)->assertSessionHasNoErrors()->assertSessionHas('success');
    expect(FormSubmission::query()->count())->toBe(1)->and(FormSubmission::query()->first()->ip_hash)->toHaveLength(64);
    Notification::assertSentOnDemand(FormSubmissionReceived::class);
});

it('refuse une réponse invalide, un honeypot rempli et un envoi trop rapide', function () {
    $form = builderForm();
    $this->post(route('builder.form.submit', $form), builderSpam(['fields' => ['f1' => '', 'f2' => 'pas-un-mail']]))->assertSessionHasErrors(['fields.f1', 'fields.f2', 'fields.f3']);
    $this->post(route('builder.form.submit', $form), builderSpam(['fields' => ['f1' => 'A', 'f2' => 'a@b.bf', 'f3' => '1'], 'website' => 'http://spam.test']))->assertSessionHasErrors('form');
    $this->post(route('builder.form.submit', $form), builderSpam(['fields' => ['f1' => 'A', 'f2' => 'a@b.bf', 'f3' => '1']], 0.5))->assertSessionHasErrors('form');
    expect(FormSubmission::query()->count())->toBe(0);
});

it('limite le débit des envois de formulaire', function () {
    RateLimiter::clear('builder-forms');
    $form = builderForm();
    $data = fn () => builderSpam(['fields' => ['f1' => 'A', 'f2' => 'a@b.bf', 'f3' => '1']]);
    foreach (range(1, 6) as $i) {
        $this->post(route('builder.form.submit', $form), $data())->assertSessionHasNoErrors();
    }
    $this->post(route('builder.form.submit', $form), $data())->assertStatus(429);
});

it('exporte les réponses en CSV en neutralisant les formules', function () {
    $form = builderForm();
    $form->submissions()->create(['data' => [['key' => 'f1', 'label' => 'Nom', 'value' => '=1+1'], ['key' => 'f2', 'label' => 'E-mail', 'value' => 'a@b.bf']], 'ip_hash' => 'x']);
    $res = $this->actingAs(builderStaff())->get(route('admin.builder.forms.export', $form))->assertOk();
    expect($res->streamedContent())->toContain("'=1+1")->toContain('Nom;E-mail');
});

it('crée un formulaire depuis l’administration', function () {
    $this->actingAs(builderStaff())->post(route('admin.builder.forms.store'), [
        'name' => 'Rappel', 'submit_label' => 'Envoyer', 'success_message' => 'Merci', 'is_active' => true, 'notify_email' => 'a@b.bf',
        'fields' => [['label' => 'Nom', 'type' => 'text', 'required' => true], ['label' => 'Choix', 'type' => 'select', 'options' => ['A', 'B']]],
    ])->assertSessionHasNoErrors();
    expect(Form::query()->where('name', 'Rappel')->first()->fields)->toHaveCount(2);
});

// ---------- Médiathèque ----------

it('téléverse une image avec texte alternatif sous un nom aléatoire', function () {
    Storage::fake('public');
    $png = UploadedFile::fake()->image('Photo de classe.png', 20, 20);
    $this->actingAs(builderStaff())->post(route('admin.builder.media.store'), ['file' => $png, 'alt' => 'Classe en séance'])->assertSessionHasNoErrors();
    $m = Media::query()->firstOrFail();
    expect($m->path)->toMatch('~^builder/\d{4}/[0-9a-z]{26}\.png$~i')->and($m->mime)->toBe('image/png');
    Storage::disk('public')->assertExists($m->path);
});

it('exige le texte alternatif d’une image', function () {
    Storage::fake('public');
    $this->actingAs(builderStaff())->post(route('admin.builder.media.store'), ['file' => UploadedFile::fake()->image('a.png')])->assertSessionHasErrors('alt');
});

it('refuse un exécutable renommé, un faux type et un fichier trop lourd', function () {
    Storage::fake('public');
    $staff = builderStaff();
    $exe = UploadedFile::fake()->createWithContent('photo.jpg', "MZ\x90\x00\x03\x00\x00\x00\x04\x00\x00\x00\xff\xff\x00\x00 PE\x00\x00");
    $this->actingAs($staff)->post(route('admin.builder.media.store'), ['file' => $exe, 'alt' => 'x'])->assertSessionHasErrors('file');
    $php = UploadedFile::fake()->createWithContent('image.png', '<?php echo 1; ?>');
    $this->actingAs($staff)->post(route('admin.builder.media.store'), ['file' => $php, 'alt' => 'x'])->assertSessionHasErrors('file');
    $big = UploadedFile::fake()->create('gros.pdf', 6000, 'application/pdf');
    $this->actingAs($staff)->post(route('admin.builder.media.store'), ['file' => $big])->assertSessionHasErrors('file');
    expect(Media::query()->count())->toBe(0);
});

it('purifie un SVG téléversé', function () {
    Storage::fake('public');
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(2)</script><rect width="5" height="5" onclick="x()"/></svg>';
    $this->actingAs(builderStaff())->post(route('admin.builder.media.store'), ['file' => UploadedFile::fake()->createWithContent('logo.svg', $svg), 'alt' => 'Logo'])->assertSessionHasNoErrors();
    $stored = Storage::disk('public')->get(Media::query()->firstOrFail()->path);
    expect($stored)->toContain('<rect')->not->toContain('script')->not->toContain('onload')->not->toContain('onclick');
});

it('refuse de supprimer un média utilisé', function () {
    Storage::fake('public');
    $staff = builderStaff();
    $this->actingAs($staff)->post(route('admin.builder.media.store'), ['file' => UploadedFile::fake()->image('a.png'), 'alt' => 'A']);
    $m = Media::query()->firstOrFail();
    builderPage(['blocks' => [['id' => 'i1', 'type' => 'image', 'props' => ['src' => $m->url(), 'alt' => 'A'], 'style' => [], 'children' => []]]]);
    $this->actingAs($staff)->delete(route('admin.builder.media.destroy', $m))->assertSessionHas('error');
    expect(Media::query()->count())->toBe(1);
    Page::query()->delete();
    $this->actingAs($staff)->delete(route('admin.builder.media.destroy', $m))->assertSessionHas('success');
    expect(Media::query()->count())->toBe(0);
});

// ---------- Redirections, menus, SEO ----------

it('redirige en 301 avant le 404 et détecte les boucles', function () {
    $staff = builderStaff();
    $this->actingAs($staff)->post(route('admin.builder.redirects.store'), ['from_path' => '/ancienne-page/', 'to_path' => '/contact', 'status_code' => 301])->assertSessionHasNoErrors();
    auth()->logout();
    $this->get('/ancienne-page')->assertStatus(301)->assertRedirect('/contact');
    expect(Redirect::query()->first()->hits)->toBe(1);
    $this->get('/page-inexistante-xyz')->assertNotFound();

    $this->actingAs($staff)->post(route('admin.builder.redirects.store'), ['from_path' => '/contact', 'to_path' => '/ancienne-page', 'status_code' => 302])->assertSessionHasErrors('to_path');
    $this->actingAs($staff)->post(route('admin.builder.redirects.store'), ['from_path' => '/a', 'to_path' => '/a', 'status_code' => 301])->assertSessionHasErrors('to_path');
    $this->actingAs($staff)->post(route('admin.builder.redirects.store'), ['from_path' => '/x', 'to_path' => 'javascript:alert(1)', 'status_code' => 301])->assertSessionHasErrors('to_path');
});

it('enregistre un menu sur deux niveaux et le partage aux pages', function () {
    $items = [['label' => 'Accueil', 'url' => '/', 'children' => []], ['label' => 'Démarche', 'url' => '/p/x', 'children' => [['label' => 'Contact', 'url' => '/contact']]]];
    $this->actingAs(builderStaff())->put(route('admin.builder.menus.update', 'main'), ['items' => $items])->assertSessionHasNoErrors();
    $this->actingAs(builderStaff())->put(route('admin.builder.menus.update', 'main'), ['items' => [['label' => 'Piège', 'url' => 'javascript:alert(1)']]])->assertSessionHasErrors('items.0.url');
    $this->get(route('builder.page', 'x'));
    builderPage(['status' => PageStatus::Published]);
    $this->get(route('builder.page', 'page-test'))->assertInertia(fn (Assert $p) => $p->where('menus.main.1.children.0.label', 'Contact'));
});

it('ne liste dans sitemap.xml que ce qui est publié', function () {
    builderPage(['status' => PageStatus::Published, 'slug' => 'en-ligne', 'title' => 'En ligne']);
    builderPage(['status' => PageStatus::Draft, 'slug' => 'brouillon-secret', 'title' => 'Brouillon']);
    builderPage(['status' => PageStatus::Scheduled, 'publish_at' => now()->addWeek(), 'slug' => 'plus-tard', 'title' => 'Plus tard']);
    $res = $this->get('/sitemap.xml')->assertOk();
    expect($res->headers->get('Content-Type'))->toContain('xml');
    $res->assertSee(route('builder.page', 'en-ligne'), false)->assertDontSee('brouillon-secret')->assertDontSee('plus-tard');
    $this->get('/robots.txt')->assertOk()->assertSee('Sitemap:', false);
});

it('renvoie 404 quand le module est désactivé', function () {
    builderPage(['status' => PageStatus::Published]);
    app(ModuleRegistry::class)->disable('constructeur');
    $this->get(route('builder.page', 'page-test'))->assertNotFound();
    $this->actingAs(builderStaff())->get(route('admin.builder.pages.index'))->assertNotFound();
});
