<?php

declare(strict_types=1);

namespace App\Modules\Offres\Http\Controllers\Admin;

use App\Modules\Offres\Actions\RecordFormulaVersion;
use App\Modules\Offres\Http\Requests\OfferItemRequest;
use App\Modules\Offres\Models\Formula;
use App\Modules\Offres\Models\OfferItem;
use App\Modules\Offres\Models\Sector;
use App\Modules\Offres\Support\Slugger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** CRUD du catalogue d'éléments vendables (OFF-02). */
class OfferItemController
{
    public function __construct(private readonly RecordFormulaVersion $versions) {}

    public function store(OfferItemRequest $request): RedirectResponse
    {
        $item = DB::transaction(function () use ($request) {
            $data = $this->payload($request->validated());
            $item = new OfferItem($data);
            $item->slug = ($data['slug'] ?? null) ?: Slugger::unique(OfferItem::class, $data['title']);
            $item->position = (int) OfferItem::query()->max('position') + 1;
            $item->save();
            $item->sectors()->sync($this->sectorIds($request->validated('sectors') ?? []));

            return $item;
        });
        activity('offres')->causedBy($request->user())->performedOn($item)->log('item.created');

        return to_route('admin.offers.catalogue', ['element' => $item->ulid])->with('success', 'Élément ajouté au catalogue.');
    }

    public function update(OfferItemRequest $request, OfferItem $offerItem): RedirectResponse
    {
        DB::transaction(function () use ($request, $offerItem) {
            $data = $this->payload($request->validated());
            $data['slug'] = ($data['slug'] ?? null) ?: Slugger::unique(OfferItem::class, $data['title'], $offerItem->id);
            $offerItem->update($data);
            $offerItem->sectors()->sync($this->sectorIds($request->validated('sectors') ?? []));

            // Le prix de base entre dans les formules : leurs versions sont mises à jour (OFF-09).
            Formula::query()->whereHas('formulaItems', fn ($q) => $q->where('offer_item_id', $offerItem->id))
                ->get()->each(fn (Formula $f) => $this->versions->handle($f, $request->user()));
        });
        activity('offres')->causedBy($request->user())->performedOn($offerItem)->log('item.updated');

        return to_route('admin.offers.catalogue', ['element' => $offerItem->ulid])->with('success', 'Élément enregistré.');
    }

    public function destroy(Request $request, OfferItem $offerItem): RedirectResponse
    {
        if ($offerItem->formulaItems()->exists()) {
            return back()->with('error', 'Cet élément est utilisé dans une formule : retirez-le d’abord de la composition.');
        }
        $offerItem->delete();
        activity('offres')->causedBy($request->user())->performedOn($offerItem)->log('item.deleted');

        return to_route('admin.offers.catalogue')->with('success', 'Élément placé dans la corbeille.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function payload(array $data): array
    {
        unset($data['sectors']);
        $data['contents'] = array_values(array_filter(array_map('trim', $data['contents'] ?? []), fn ($v) => $v !== ''));
        $data['steps'] = array_values($data['steps'] ?? []);
        $data['faq'] = array_values($data['faq'] ?? []);
        $data['is_featured'] = (bool) ($data['is_featured'] ?? false);

        return $data;
    }

    /**
     * @param  array<int, string>  $ulids
     * @return array<int, int>
     */
    private function sectorIds(array $ulids): array
    {
        return Sector::query()->whereIn('ulid', $ulids)->pluck('id')->all();
    }
}
