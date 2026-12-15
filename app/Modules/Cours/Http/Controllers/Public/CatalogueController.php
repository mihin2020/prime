<?php

declare(strict_types=1);

namespace App\Modules\Cours\Http\Controllers\Public;

use App\Modules\Cours\Enums\CourseLevel;
use App\Modules\Cours\Models\Course;
use App\Modules\Cours\Models\CourseCategory;
use App\Modules\Cours\Services\CoursePresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Catalogue des cours /formations (CDC §8.6, maquette Catalogue). Filtres conservés dans l'URL (LMS-CAT-04). */
class CatalogueController
{
    public const SORTS = ['populaires' => 'Plus populaires', 'recents' => 'Plus récents', 'notes' => 'Mieux notés', 'prix-asc' => 'Prix croissant', 'prix-desc' => 'Prix décroissant'];

    public function index(Request $request, CoursePresenter $presenter): Response
    {
        $filters = [
            'q' => mb_substr(trim((string) $request->query('q', '')), 0, 100),
            'categorie' => array_values(array_filter((array) $request->query('categorie', []), 'is_string')),
            'niveau' => array_values(array_filter((array) $request->query('niveau', []), fn ($v) => is_string($v) && CourseLevel::tryFrom($v))),
            'prix' => in_array($request->query('prix'), ['gratuit', 'payant'], true) ? (string) $request->query('prix') : '',
            'tri' => array_key_exists((string) $request->query('tri'), self::SORTS) ? (string) $request->query('tri') : 'populaires',
        ];

        $base = fn (): Builder => Course::query()->published()->whereNull('cohort_ulid');
        $query = CoursePresenter::withStats($base()->with('category'));

        if ($filters['q'] !== '') {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $filters['q']).'%';
            $query->where(fn (Builder $q) => $q->where('title', 'like', $like)->orWhere('subtitle', 'like', $like));
        }
        if ($filters['categorie']) {
            $ids = CourseCategory::query()->whereIn('slug', $filters['categorie'])->pluck('id');
            $ids = $ids->merge(CourseCategory::query()->whereIn('parent_id', $ids)->pluck('id'));
            $query->whereIn('category_id', $ids);
        }
        if ($filters['niveau']) {
            $query->whereIn('level', $filters['niveau']);
        }
        if ($filters['prix'] === 'gratuit') {
            $query->where('price', 0);
        } elseif ($filters['prix'] === 'payant') {
            $query->where('price', '>', 0);
        }

        match ($filters['tri']) {
            'recents' => $query->orderByDesc('published_at'),
            'notes' => $query->orderByDesc('rating_avg'),
            'prix-asc' => $query->orderBy('price'),
            'prix-desc' => $query->orderByDesc('price'),
            default => $query->orderByDesc('is_featured')->orderByDesc('students_count'),
        };
        $query->orderBy('id');

        $paginator = $query->paginate(12)->withQueryString();

        return Inertia::render('Public/Cours/Index', [
            'courses' => [
                'data' => collect($paginator->items())->map(fn (Course $c) => $presenter->card($c))->values(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'prev_url' => $paginator->previousPageUrl(),
                'next_url' => $paginator->nextPageUrl(),
            ],
            'filters' => $filters,
            'total_all' => $base()->count(),
            'categories' => CourseCategory::query()->where('is_active', true)->whereNull('parent_id')->orderBy('position')
                ->withCount(['courses' => fn ($q) => $q->published()->whereNull('cohort_ulid')])->get()
                ->map(fn (CourseCategory $c) => ['slug' => $c->slug, 'name' => $c->name, 'count' => $c->courses_count])->values(),
            'levels' => collect(CourseLevel::cases())->map(fn (CourseLevel $l) => [
                'value' => $l->value, 'label' => $l->label(), 'count' => $base()->where('level', $l->value)->count(),
            ])->filter(fn ($l) => $l['count'] > 0)->values(),
            'price_counts' => ['gratuit' => $base()->where('price', 0)->count(), 'payant' => $base()->where('price', '>', 0)->count()],
            'sorts' => collect(self::SORTS)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
        ]);
    }

    /** Alias attendu par l'en-tête du site : /catalogue → /formations (filtres conservés). */
    public function redirect(Request $request): RedirectResponse
    {
        return redirect()->route('cours.index', $request->query(), 301);
    }
}
