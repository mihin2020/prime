<?php

declare(strict_types=1);

namespace App\Modules\Site\Support;

use App\Core\Contracts\PublicFeeds;
use App\Core\Settings\SettingsRepository;
use App\Modules\Site\Enums\HomeVariant;
use App\Modules\Site\Models\Faq;
use App\Modules\Site\Models\KeyFigure;
use App\Modules\Site\Models\Post;
use App\Modules\Site\Models\Testimonial;
use Throwable;

/**
 * Données publiques du site : accueil actif, flux des autres modules,
 * témoignages, articles, FAQ et chiffres clés, mis en forme pour Inertia.
 */
class SiteContent
{
    /** Flux lus pour les accueils (clé PublicFeeds => clé de la prop, limite). */
    private const FEEDS = [
        'programmes.featured' => ['programmes', 3],
        'courses.featured' => ['courses', 6],
        'cohorts.upcoming' => ['cohorts', 3],
        'sectors.all' => ['sectors', 6],
        'formulas.featured' => ['formulas', 3],
        'services.featured' => ['services', 6],
    ];

    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly PublicFeeds $feeds,
    ) {}

    public function activeHome(): HomeVariant
    {
        return HomeVariant::fromSetting($this->settings->get('active_home'));
    }

    public function setActiveHome(HomeVariant $variant): void
    {
        $this->settings->set('active_home', $variant->value, 'appearance');
    }

    /**
     * @return array<string, mixed>
     */
    public function homeProps(HomeVariant $variant, bool $preview = false): array
    {
        return [
            'variant' => $variant->value,
            'preview' => $preview ? ['label' => $variant->label()] : null,
            'feeds' => $this->feeds(),
            'testimonials' => $this->testimonials(),
            'posts' => $this->recentPosts(3),
            'faqs' => $this->homeFaqs(),
            'figures' => $this->figures(),
        ];
    }

    /**
     * Un module absent, désactivé ou en erreur renvoie une liste vide : la section est masquée.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function feeds(): array
    {
        $out = [];
        foreach (self::FEEDS as $key => [$prop, $limit]) {
            try {
                $out[$prop] = array_values($this->feeds->get($key, $limit));
            } catch (Throwable $e) {
                report($e);
                $out[$prop] = [];
            }
        }

        return $out;
    }

    /** @return array<int, array<string, mixed>> */
    public function testimonials(int $limit = 8): array
    {
        return Testimonial::query()->where('is_published', true)->orderBy('position')->orderBy('id')->limit($limit)->get()
            ->map(fn (Testimonial $t) => [
                'id' => $t->ulid,
                'name' => $t->author_name,
                'role' => $t->author_role,
                'organization' => $t->organization,
                'location' => $t->location,
                'quote' => $t->quote,
                'rating' => $t->rating,
            ])->all();
    }

    /** @return array<int, array<string, mixed>> */
    public function recentPosts(int $limit = 3, ?int $exceptId = null, ?int $categoryId = null): array
    {
        return Post::query()->published()->with('category:id,name,slug')
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))
            ->when($categoryId, fn ($q) => $q->where('post_category_id', $categoryId))
            ->latest('published_at')->limit($limit)->get()
            ->map(fn (Post $p) => self::postCard($p))->all();
    }

    /** @return array<int, array<string, mixed>> */
    public function homeFaqs(): array
    {
        return Faq::query()->where('is_published', true)->where('show_on_home', true)->orderBy('position')->limit(6)->get()
            ->map(fn (Faq $f) => ['id' => $f->ulid, 'question' => $f->question, 'answer' => $f->answer])->all();
    }

    /** Chiffres clés publiés et renseignés (une valeur vide n'est jamais affichée). */
    public function figures(): array
    {
        return KeyFigure::query()->where('is_published', true)->whereNotNull('value')->where('value', '!=', '')
            ->orderBy('position')->limit(4)->get()
            ->map(fn (KeyFigure $k) => ['id' => $k->ulid, 'value' => $k->value, 'suffix' => $k->suffix, 'label' => $k->label])->all();
    }

    /** @return array<string, mixed> */
    public static function postCard(Post $p): array
    {
        return [
            'id' => $p->ulid,
            'title' => $p->title,
            'slug' => $p->slug,
            'excerpt' => $p->excerpt,
            'category' => $p->category ? ['name' => $p->category->name, 'slug' => $p->category->slug] : null,
            'published_at' => $p->published_at?->toIso8601String(),
            'reading_minutes' => $p->reading_minutes,
            'is_featured' => $p->is_featured,
        ];
    }
}
