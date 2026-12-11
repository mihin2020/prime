<?php

require_once __DIR__.'/helpers.php';

use App\Modules\Site\Database\Seeders\SiteDemoSeeder;
use App\Modules\Site\Enums\QuoteStatus;
use App\Modules\Site\Models\ContactMessage;
use App\Modules\Site\Models\Faq;
use App\Modules\Site\Models\KeyFigure;
use App\Modules\Site\Models\Page;
use App\Modules\Site\Models\Post;
use App\Modules\Site\Models\PostCategory;
use App\Modules\Site\Models\QuoteRequest;
use App\Modules\Site\Models\Testimonial;
use Inertia\Testing\AssertableInertia as Assert;

it('refuse l’administration des contenus à un apprenant, un formateur et un visiteur', function () {
    $this->get(route('admin.pages.index'))->assertRedirect(route('login'));
    $this->actingAs(userWithRole('student'))->get(route('admin.pages.index'))->assertForbidden();
    $this->actingAs(userWithRole('instructor'))->get(route('admin.pages.messages.index'))->assertForbidden();
    $this->actingAs(userWithRole('student'))->post(route('admin.pages.faqs.store'), ['theme' => 'x', 'question' => 'y', 'answer' => 'z'])->assertForbidden();
});

it('distingue la lecture (cms.page.view) de la gestion (cms.page.manage) pour le personnel', function () {
    $staff = userWithRole('staff');
    $staff->syncPermissions([]);
    $this->actingAs($staff)->get(route('admin.pages.index'))->assertForbidden();

    $staff->givePermissionTo('cms.page.view');
    $this->actingAs($staff->fresh())->get(route('admin.pages.index'))->assertOk();
    $this->actingAs($staff->fresh())->get(route('admin.pages.posts.create'))->assertForbidden();

    $staff->givePermissionTo('cms.page.manage');
    $this->actingAs($staff->fresh())->get(route('admin.pages.posts.create'))->assertOk();
});

it('affiche toutes les pages d’administration à un super-administrateur', function (string $name, string $component) {
    $this->seed(SiteDemoSeeder::class);
    $this->actingAs(userWithRole('super-admin'))->get(route($name))->assertOk()->assertInertia(fn (Assert $p) => $p->component($component));
})->with([
    ['admin.pages.index', 'Admin/Site/Index'],
    ['admin.pages.posts.index', 'Admin/Site/Posts/Index'],
    ['admin.pages.posts.create', 'Admin/Site/Posts/Form'],
    ['admin.pages.categories.index', 'Admin/Site/Categories/Index'],
    ['admin.pages.faqs.index', 'Admin/Site/Faqs/Index'],
    ['admin.pages.testimonials.index', 'Admin/Site/Testimonials/Index'],
    ['admin.pages.figures.index', 'Admin/Site/Figures/Index'],
    ['admin.pages.legal.index', 'Admin/Site/Pages/Index'],
    ['admin.pages.messages.index', 'Admin/Site/Messages/Index'],
    ['admin.pages.quotes.index', 'Admin/Site/Quotes/Index'],
]);

it('gère les articles et leurs catégories', function () {
    $admin = userWithRole('super-admin');
    $this->actingAs($admin)->post(route('admin.pages.categories.store'), ['name' => 'Relations humaines'])->assertSessionHasNoErrors();
    $category = PostCategory::query()->sole();
    expect($category->slug)->toBe('relations-humaines');

    $this->actingAs($admin)->post(route('admin.pages.posts.store'), [
        'title' => 'Réussir son team building', 'post_category_id' => $category->id, 'body' => '<h2>Préparer</h2><p>Texte</p>',
        'tags' => 'cohésion, équipe', 'status' => 'published', 'published_at' => now()->subHour()->format('Y-m-d\TH:i'),
    ])->assertSessionHasNoErrors();

    $post = Post::query()->sole();
    expect($post->slug)->toBe('reussir-son-team-building')->and($post->tags)->toBe(['cohésion', 'équipe'])->and($post->author_id)->toBe($admin->id);
    $this->get('/blog/reussir-son-team-building')->assertOk();

    $this->actingAs($admin)->get(route('admin.pages.posts.edit', $post))->assertOk();
    $this->actingAs($admin)->put(route('admin.pages.posts.update', $post), ['title' => 'Titre modifié', 'slug' => $post->slug, 'body' => '<p>x</p>', 'status' => 'draft'])->assertSessionHasNoErrors();
    expect($post->fresh()->title)->toBe('Titre modifié');

    $this->actingAs($admin)->delete(route('admin.pages.posts.destroy', $post))->assertRedirect(route('admin.pages.posts.index'));
    expect(Post::query()->count())->toBe(0)->and(Post::withTrashed()->count())->toBe(1);
});

it('exige une date pour publier un article', function () {
    $this->actingAs(userWithRole('super-admin'))->post(route('admin.pages.posts.store'), ['title' => 'X', 'body' => '<p>x</p>', 'status' => 'published'])
        ->assertSessionHasErrors('published_at');
});

it('gère la FAQ, les témoignages et les chiffres clés', function () {
    $admin = userWithRole('super-admin');

    $this->actingAs($admin)->post(route('admin.pages.faqs.store'), ['theme' => 'Certificats', 'question' => 'Q ?', 'answer' => 'R.', 'is_published' => '1'])->assertSessionHasNoErrors();
    $faq = Faq::query()->sole();
    $this->actingAs($admin)->put(route('admin.pages.faqs.update', $faq), ['theme' => 'Certificats', 'question' => 'Question ?', 'answer' => 'R.', 'show_on_home' => '1'])->assertSessionHasNoErrors();
    expect($faq->fresh()->show_on_home)->toBeTrue()->and($faq->fresh()->is_published)->toBeFalse();
    $this->actingAs($admin)->delete(route('admin.pages.faqs.destroy', $faq));
    expect(Faq::query()->count())->toBe(0);

    $this->actingAs($admin)->post(route('admin.pages.testimonials.store'), ['author_name' => 'Awa', 'quote' => 'Très utile.', 'rating' => 5, 'is_published' => '1'])->assertSessionHasNoErrors();
    expect(Testimonial::query()->sole()->author_name)->toBe('Awa');

    $this->actingAs($admin)->post(route('admin.pages.figures.store'), ['value' => '250+', 'label' => 'personnes formées', 'is_published' => '1'])->assertSessionHasNoErrors();
    expect(KeyFigure::query()->sole()->value)->toBe('250+');
});

it('empêche la suppression d’une page légale liée au pied de page', function () {
    $page = Page::query()->where('slug', 'mentions-legales')->firstOrFail();
    $this->actingAs(userWithRole('super-admin'))->delete(route('admin.pages.legal.destroy', $page))->assertRedirect();
    expect(Page::query()->where('slug', 'mentions-legales')->exists())->toBeTrue();
});

it('permet de consulter un message et une demande de devis et d’en changer le statut', function () {
    $admin = userWithRole('super-admin');
    $message = ContactMessage::query()->create(['name' => 'Awa', 'email' => 'awa@example.bf', 'subject' => 'Autre', 'message' => 'Bonjour à vous', 'consented_at' => now()]);
    $quote = QuoteRequest::query()->create([
        'organization_name' => 'Pharmacie du Centre', 'organization_type' => 'health', 'location' => 'Ouagadougou', 'participants' => 5,
        'needs' => ['support'], 'contact_name' => 'Issouf', 'contact_role' => 'Autre', 'contact_phone' => '+22670000000',
        'contact_email' => 'i@example.bf', 'meeting_mode' => 'online', 'meeting_at' => now()->addDays(3), 'consented_at' => now(),
    ]);

    $this->actingAs($admin)->get(route('admin.pages.messages.show', $message))->assertOk()->assertInertia(fn (Assert $p) => $p->where('message.email', 'awa@example.bf'));
    $this->actingAs($admin)->put(route('admin.pages.messages.update', $message), ['status' => 'handled'])->assertSessionHasNoErrors();
    expect($message->fresh()->status->value)->toBe('handled');

    $this->actingAs($admin)->get(route('admin.pages.quotes.show', $quote))->assertOk()->assertInertia(fn (Assert $p) => $p->where('quote.status', 'new'));
    $this->actingAs($admin)->put(route('admin.pages.quotes.update', $quote), ['status' => 'meeting_planned', 'internal_notes' => 'Rappeler lundi'])->assertSessionHasNoErrors();
    expect($quote->fresh()->status)->toBe(QuoteStatus::MeetingPlanned)->and($quote->fresh()->internal_notes)->toBe('Rappeler lundi');

    $this->actingAs($admin)->put(route('admin.pages.quotes.update', $quote), ['status' => 'inconnu'])->assertSessionHasErrors('status');
});
