<?php

declare(strict_types=1);

namespace App\Modules\Offres;

use App\Core\Contracts\PublicFeeds;
use App\Core\Contracts\PurchasableResolver;
use App\Core\Modules\BaseModuleServiceProvider;
use App\Core\Modules\ModuleRegistry;
use App\Modules\Offres\Enums\FormulaItemKind;
use App\Modules\Offres\Models\Formula;
use App\Modules\Offres\Models\FormulaItem;
use App\Modules\Offres\Models\OfferItem;
use App\Modules\Offres\Models\Sector;
use App\Modules\Offres\Support\FormulaPricing;
use App\Modules\Offres\Support\OfferPresenter;
use Illuminate\Support\Facades\Route;

/**
 * Module « Secteurs, offres et formules » (CDC §16.9) : enregistre le type vendable
 * « formula » et alimente les flux du site public (secteurs, formules, services).
 */
class OffresServiceProvider extends BaseModuleServiceProvider
{
    protected string $slug = 'offres';

    public function register(): void
    {
        $this->app->singleton(FormulaPricing::class);
    }

    protected function bootModule(): void
    {
        $this->app->make(PurchasableResolver::class)->register(Formula::PURCHASABLE_TYPE, Formula::class);

        $feeds = $this->app->make(PublicFeeds::class);
        $enabled = fn (): bool => $this->app->make(ModuleRegistry::class)->enabled('offres');

        $feeds->provide('sectors.all', function (int $limit) use ($enabled): array {
            if (! $enabled()) {
                return [];
            }

            return Sector::query()->published()->ordered()
                ->withCount(['formulas' => fn ($q) => $q->published()])
                ->limit($limit)->get()
                ->map(fn (Sector $s) => [
                    ...array_intersect_key(OfferPresenter::sector($s), array_flip(['ulid', 'name', 'slug', 'description', 'icon', 'url'])),
                    'formulas_count' => (int) $s->formulas_count,
                ])->all();
        });

        $feeds->provide('formulas.featured', function (int $limit) use ($enabled): array {
            if (! $enabled()) {
                return [];
            }

            return Formula::query()->published()->where('is_featured', true)->ordered()
                ->with(['sectors' => fn ($q) => $q->published()->ordered(), 'formulaItems.item'])
                ->limit($limit)->get()
                ->map(fn (Formula $f) => [
                    'ulid' => $f->ulid,
                    'name' => $f->name,
                    'sector' => $f->sectors->first()?->name,
                    'badge' => $f->badge,
                    'duration' => $f->duration,
                    'price_label' => $f->priceLabel(),
                    'included' => $f->show_details
                        ? $f->formulaItems->filter(fn (FormulaItem $fi) => $fi->kind === FormulaItemKind::Included)->map(fn (FormulaItem $fi) => $fi->item->title)->values()->all()
                        : [],
                    'url' => Route::has('offres.index')
                        ? route('offres.index', array_filter(['secteur' => $f->sectors->first()?->slug])).'#formule-'.$f->slug
                        : null,
                ])->all();
        });

        $feeds->provide('services.featured', function (int $limit) use ($enabled): array {
            if (! $enabled()) {
                return [];
            }

            return OfferItem::query()->published()->where('is_featured', true)->ordered()
                ->limit($limit)->get()
                ->map(fn (OfferItem $i) => array_intersect_key(OfferPresenter::itemCard($i), array_flip(['ulid', 'title', 'slug', 'type_label', 'format', 'price_label', 'url'])))
                ->all();
        });
    }
}
