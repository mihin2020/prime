<?php

declare(strict_types=1);

namespace App\Modules\Offres\Http\Controllers\Admin;

use App\Modules\Offres\Actions\RecordFormulaVersion;
use App\Modules\Offres\Enums\FormulaItemKind;
use App\Modules\Offres\Http\Requests\FormulaItemRequest;
use App\Modules\Offres\Models\Formula;
use App\Modules\Offres\Models\FormulaItem;
use App\Modules\Offres\Models\OfferItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Composition d'une formule : ajout, inclus ou option, prix d'option, quantité, ordre (OFF-03). */
class FormulaItemController
{
    public function __construct(private readonly RecordFormulaVersion $versions) {}

    public function store(FormulaItemRequest $request, Formula $formula): RedirectResponse
    {
        $data = $request->validated();
        $item = OfferItem::query()->where('ulid', $data['item'])->firstOrFail();
        if ($formula->formulaItems()->where('offer_item_id', $item->id)->exists()) {
            return back()->with('error', 'Cet élément fait déjà partie de la formule.');
        }

        DB::transaction(function () use ($formula, $item, $data, $request) {
            $formula->formulaItems()->create([
                'offer_item_id' => $item->id,
                'kind' => $data['kind'],
                'option_price' => $data['kind'] === FormulaItemKind::Option->value ? ($data['option_price'] ?? null) : null,
                'quantity' => $data['quantity'],
                'position' => (int) $formula->formulaItems()->max('position') + 1,
            ]);
            $this->versions->handle($formula, $request->user());
        });

        return back()->with('success', 'Élément ajouté à la formule.');
    }

    public function update(FormulaItemRequest $request, Formula $formula, FormulaItem $formulaItem): RedirectResponse
    {
        abort_unless($formulaItem->offer_formula_id === $formula->id, 404);
        $data = $request->validated();

        DB::transaction(function () use ($formula, $formulaItem, $data, $request) {
            $formulaItem->update([
                'kind' => $data['kind'],
                'option_price' => $data['kind'] === FormulaItemKind::Option->value ? ($data['option_price'] ?? null) : null,
                'quantity' => $data['quantity'],
            ]);
            $this->versions->handle($formula, $request->user());
        });

        return back()->with('success', 'Composition enregistrée.');
    }

    public function destroy(Request $request, Formula $formula, FormulaItem $formulaItem): RedirectResponse
    {
        abort_unless($formulaItem->offer_formula_id === $formula->id, 404);

        DB::transaction(function () use ($formula, $formulaItem, $request) {
            $formulaItem->delete();
            $this->versions->handle($formula, $request->user());
        });

        return back()->with('success', 'Élément retiré de la formule.');
    }

    public function move(Request $request, Formula $formula, FormulaItem $formulaItem): RedirectResponse
    {
        abort_unless($formulaItem->offer_formula_id === $formula->id, 404);
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        DB::transaction(function () use ($formula, $formulaItem, $direction, $request) {
            $ordered = $formula->formulaItems()->lockForUpdate()->get()->values();
            $index = $ordered->search(fn (FormulaItem $fi) => $fi->id === $formulaItem->id);
            $target = $direction === 'up' ? $index - 1 : $index + 1;
            if ($index === false || ! isset($ordered[$target])) {
                return;
            }
            $list = $ordered->all();
            [$list[$index], $list[$target]] = [$list[$target], $list[$index]];
            foreach ($list as $position => $fi) {
                if ($fi->position !== $position) {
                    $fi->forceFill(['position' => $position])->save();
                }
            }
            $this->versions->handle($formula, $request->user());
        });

        return back();
    }
}
