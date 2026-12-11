<?php

declare(strict_types=1);

namespace App\Modules\Offres\Http\Controllers\Public;

use App\Modules\Offres\Http\Requests\SimulateRequest;
use App\Modules\Offres\Models\DiscountRule;
use App\Modules\Offres\Models\Formula;
use App\Modules\Offres\Models\OfferItem;
use App\Modules\Offres\Models\Sector;
use App\Modules\Offres\Support\FormulaPricing;
use App\Modules\Offres\Support\OfferPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Offres et formules par secteur, simulateur d'estimation (CDC §5.1, OFF-05 à OFF-07). */
class OfferController
{
    public function index(Request $request): Response
    {
        $sectors = Sector::query()->published()->ordered()
            ->with([
                'formulas' => fn ($q) => $q->published()->ordered()->with(['formulaItems.item', 'sectors']),
                'items' => fn ($q) => $q->published()->ordered(),
                'discountRules' => fn ($q) => $q->where('is_active', true),
            ])
            ->get()
            ->filter(fn (Sector $s) => $s->formulas->isNotEmpty() || $s->items->isNotEmpty());

        $requested = is_string($request->query('secteur')) ? $request->query('secteur') : null;
        $initial = $sectors->firstWhere('slug', $requested) ?? $sectors->first(fn (Sector $s) => $s->formulas->isNotEmpty()) ?? $sectors->first();

        return Inertia::render('Public/Offres/Index', [
            'sectors' => $sectors->map(fn (Sector $s) => [
                ...OfferPresenter::sector($s),
                'formulas' => $s->formulas->map(fn (Formula $f) => OfferPresenter::formula($f))->values(),
                'items' => $s->items->map(fn (OfferItem $i) => [
                    'slug' => $i->slug,
                    'title' => $i->title,
                    'price_label' => $i->priceLabel(),
                    'is_quote' => $i->isQuoteOnly(),
                ])->values(),
                'discounts' => $s->discountRules->map(fn (DiscountRule $r) => $r->describe())->values(),
            ])->values(),
            'initialSector' => $initial?->slug,
            'quoteRoute' => 'devis',
        ]);
    }

    /**
     * Estimation HT calculée côté serveur : seuls les identifiants des éléments cochés
     * et les quantités sont lus ; tout prix envoyé par le client est ignoré.
     */
    public function simulate(SimulateRequest $request, FormulaPricing $pricing): JsonResponse
    {
        $data = $request->validated();
        $participants = (int) ($data['participants'] ?? 1);
        $establishments = (int) ($data['establishments'] ?? 1);
        $slugs = array_values(array_filter($data['items'] ?? [], 'is_string'));

        if (! empty($data['formula'])) {
            $formula = Formula::query()->published()->where('slug', $data['formula'])
                ->with(['formulaItems.item', 'sectors'])->firstOrFail();

            return response()->json($pricing->forFormula($formula, $slugs, $participants, $establishments));
        }

        $items = OfferItem::query()->published()->whereIn('slug', $slugs)->with('sectors:id')->ordered()->get();
        $sectorIds = ! empty($data['sector'])
            ? Sector::query()->published()->where('slug', $data['sector'])->pluck('id')->all()
            : $items->flatMap(fn (OfferItem $i) => $i->sectors->pluck('id'))->unique()->values()->all();

        return response()->json($pricing->forItems($items, $participants, $establishments, $sectorIds));
    }
}
