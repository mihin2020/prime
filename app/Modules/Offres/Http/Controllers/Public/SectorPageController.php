<?php

declare(strict_types=1);

namespace App\Modules\Offres\Http\Controllers\Public;

use App\Modules\Offres\Models\Formula;
use App\Modules\Offres\Models\OfferItem;
use App\Modules\Offres\Models\Sector;
use App\Modules\Offres\Support\OfferPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Page publique d'un secteur /secteurs/{slug} (CDC §5.1, OFF-01). */
class SectorPageController
{
    use ChecksPreview;

    public function show(Request $request, Sector $sector): Response
    {
        $preview = $this->ensureVisible($request, $sector->status);
        $sector->load([
            'items' => fn ($q) => $q->published()->ordered(),
            'formulas' => fn ($q) => $q->published()->ordered()->with(['formulaItems.item', 'sectors']),
        ]);

        return Inertia::render('Public/Secteurs/Show', [
            'preview' => $preview,
            'sector' => [
                ...OfferPresenter::sector($sector),
                'seo_title' => $sector->seo_title ?: $sector->name,
                'seo_description' => $sector->seo_description ?: $sector->description,
            ],
            'services' => $sector->items->map(function (OfferItem $i) use ($sector) {
                $i->setRelation('sectors', collect([$sector]));

                return OfferPresenter::itemCard($i);
            })->values(),
            'formulas' => $sector->formulas->map(fn (Formula $f) => OfferPresenter::formula($f))->values(),
        ]);
    }
}
