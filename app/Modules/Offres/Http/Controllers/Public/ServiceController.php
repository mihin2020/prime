<?php

declare(strict_types=1);

namespace App\Modules\Offres\Http\Controllers\Public;

use App\Modules\Offres\Enums\OfferItemType;
use App\Modules\Offres\Models\FormulaItem;
use App\Modules\Offres\Models\OfferItem;
use App\Modules\Offres\Models\Sector;
use App\Modules\Offres\Support\OfferPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Pages publiques /services et /services/{slug} (CDC §5.1). */
class ServiceController
{
    use ChecksPreview;

    public function index(Request $request): Response
    {
        $sectorSlug = is_string($request->query('secteur')) ? $request->query('secteur') : null;
        $type = OfferItemType::tryFrom((string) $request->query('type'));

        $sectors = Sector::query()->published()->ordered()->get(['id', 'ulid', 'name', 'slug']);
        $sector = $sectorSlug ? $sectors->firstWhere('slug', $sectorSlug) : null;

        $base = OfferItem::query()->published();
        $types = (clone $base)->distinct()->pluck('type')
            ->map(fn ($t) => $t instanceof OfferItemType ? $t : OfferItemType::from($t))
            ->sortBy(fn (OfferItemType $t) => array_search($t, OfferItemType::cases(), true))
            ->map(fn (OfferItemType $t) => ['value' => $t->value, 'label' => $t->label()])->values();

        $items = $base
            ->with(['sectors' => fn ($q) => $q->published()->ordered()])
            ->when($sector, fn ($q) => $q->whereHas('sectors', fn ($s) => $s->whereKey($sector->id)))
            ->when($type, fn ($q) => $q->where('type', $type->value))
            ->ordered()->get();

        return Inertia::render('Public/Services/Index', [
            'services' => $items->map(fn (OfferItem $i) => OfferPresenter::itemCard($i))->values(),
            'sectors' => $sectors->map(fn (Sector $s) => ['slug' => $s->slug, 'name' => $s->name])->values(),
            'types' => $types,
            'filters' => ['secteur' => $sector?->slug, 'type' => $type?->value],
        ]);
    }

    public function show(Request $request, OfferItem $offerItem): Response
    {
        $preview = $this->ensureVisible($request, $offerItem->status);
        $offerItem->load([
            'sectors' => fn ($q) => $q->published()->ordered(),
            'formulaItems.formula' => fn ($q) => $q->published(),
        ]);

        $formulas = $offerItem->formulaItems
            ->map(fn (FormulaItem $fi) => $fi->formula)
            ->filter()->unique('id')->sortBy('position')
            ->map(fn ($f) => ['name' => $f->name, 'slug' => $f->slug])->values();

        return Inertia::render('Public/Services/Show', [
            'preview' => $preview,
            'service' => [
                ...OfferPresenter::itemCard($offerItem),
                'objective' => $offerItem->objective,
                'description' => $offerItem->description,
                'contents' => array_values($offerItem->contents ?? []),
                'steps' => array_values($offerItem->steps ?? []),
                'audience' => $offerItem->audience,
                'faq' => array_values($offerItem->faq ?? []),
                'is_quote' => $offerItem->isQuoteOnly(),
                'price_display' => $offerItem->price_display->value,
                'base_price' => $offerItem->isQuoteOnly() ? null : $offerItem->base_price,
                'unit_suffix' => $offerItem->unitSuffix(),
                'sector_names' => $offerItem->sectors->pluck('name')->values(),
                'sector_links' => $offerItem->sectors->map(fn (Sector $s) => OfferPresenter::sector($s))->values(),
            ],
            'formulas' => $formulas,
        ]);
    }
}
