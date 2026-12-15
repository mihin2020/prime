<?php

require_once __DIR__.'/helpers.php';

use App\Modules\Site\Database\Seeders\SiteDemoSeeder;
use App\Modules\Site\Enums\PostStatus;
use App\Modules\Site\Models\Page;
use App\Modules\Site\Models\Post;
use Inertia\Testing\AssertableInertia as Assert;

it('affiche les pages publiques du module', function (string $url, string $component) {
    $this->seed(SiteDemoSeeder::class);
    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    ['/a-propos', 'Public/About'],
    ['/faq', 'Public/Faq'],
    ['/blog', 'Public/Blog/Index'],
    ['/mentions-legales', 'Public/Legal'],
    ['/confidentialite', 'Public/Legal'],
    ['/cgv', 'Public/Legal'],
    ['/cookies', 'Public/Legal'],
]);

it('crée les quatre pages légales provisoires à l’installation, marquées à valider', function () {
    expect(Page::query()->pluck('slug')->sort()->values()->all())->toBe(['cgv', 'confidentialite', 'cookies', 'mentions-legales'])
        ->and(Page::query()->where('needs_legal_review', false)->count())->toBe(0);
});

it('groupe la FAQ par thème', function () {
    $this->seed(SiteDemoSeeder::class);
    $this->get('/faq')->assertInertia(fn (Assert $page) => $page->has('groups', 4)->where('groups.0.theme', 'Inscription et paiement')->has('groups.0.items', 3));
});

it('filtre le blog par catégorie et par recherche', function () {
    $this->seed(SiteDemoSeeder::class);

    $this->get('/blog?categorie=comptabilite-des-mutuelles')->assertInertia(fn (Assert $page) => $page
        ->where('posts.total', 1)->where('posts.data.0.slug', 'comptabilite-des-mutuelles-5-erreurs-d-imputation-frequentes'));

    $this->get('/blog?q=agrément')->assertInertia(fn (Assert $page) => $page->where('posts.total', fn ($t) => $t >= 1));
    $this->get('/blog?q=zzzz-introuvable')->assertInertia(fn (Assert $page) => $page->where('posts.total', 0));
});

it('affiche un article avec sommaire automatique et articles liés', function () {
    $this->seed(SiteDemoSeeder::class);

    $this->get('/blog/csu-amu-mutualite-qui-fait-quoi')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Public/Blog/Show')
        ->where('post.toc.0.text', 'La protection sociale, le cadre général')
        ->where('post.html', fn ($html) => str_contains($html, 'id="'))
        ->has('related'));
});

it('masque un brouillon ou un article programmé au public mais pas au personnel', function () {
    $draft = Post::query()->create(['title' => 'Brouillon', 'slug' => 'brouillon', 'body' => '<p>Texte</p>', 'status' => PostStatus::Draft]);
    Post::query()->create(['title' => 'Programmé', 'slug' => 'programme', 'body' => '<p>Texte</p>', 'status' => PostStatus::Published, 'published_at' => now()->addDay()]);

    $this->get('/blog/brouillon')->assertNotFound();
    $this->get('/blog/programme')->assertNotFound();
    $this->actingAs(userWithRole('super-admin'))->get('/blog/'.$draft->slug)->assertOk()->assertInertia(fn (Assert $page) => $page->where('post.is_draft', true));
});

it('purifie le HTML des pages et des articles', function () {
    $admin = userWithRole('super-admin');
    $page = Page::query()->where('slug', 'cgv')->firstOrFail();

    $this->actingAs($admin)->put(route('admin.pages.legal.update', $page), [
        'title' => 'Conditions générales de vente',
        'body' => '<h2>Prix</h2><p onclick="alert(1)">En FCFA</p><script>alert("xss")</script><a href="javascript:alert(1)">lien</a><iframe src="https://evil.example"></iframe><iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ"></iframe>',
        'needs_legal_review' => '1',
    ])->assertSessionHasNoErrors();

    $body = $page->fresh()->body;
    expect($body)->toContain('Prix')->toContain('En FCFA')
        ->not->toContain('<script')->not->toContain('onclick')->not->toContain('javascript:')->not->toContain('evil.example')
        ->toContain('youtube-nocookie.com/embed/dQw4w9WgXcQ');

    $this->get('/cgv')->assertInertia(fn (Assert $p) => $p->where('page.body', $body));

    $post = Post::query()->create(['title' => 'Test', 'slug' => 'test', 'body' => '<p>Ok</p><img src=x onerror="alert(1)"><script>x()</script>', 'status' => PostStatus::Draft]);
    expect($post->body)->not->toContain('onerror')->not->toContain('<script');
});
