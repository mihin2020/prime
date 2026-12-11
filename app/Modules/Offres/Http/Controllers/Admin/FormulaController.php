<?php

declare(strict_types=1);

namespace App\Modules\Offres\Http\Controllers\Admin;

use App\Modules\Offres\Actions\DuplicateFormula;
use App\Modules\Offres\Actions\RecordFormulaVersion;
use App\Modules\Offres\Http\Requests\FormulaRequest;
use App\Modules\Offres\Models\Formula;
use App\Modules\Offres\Models\Sector;
use App\Modules\Offres\Support\Slugger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** CRUD des formules, ordre et duplication (OFF-03 à OFF-06, OFF-10). Chaque modification crée une version (OFF-09). */
class FormulaController
{
    public function __construct(private readonly RecordFormulaVersion $versions) {}

    public function store(FormulaRequest $request): RedirectResponse
    {
        $formula = DB::transaction(function () use ($request) {
            $data = $this->payload($request->validated());
            $formula = new Formula($data);
            $formula->slug = ($data['slug'] ?? null) ?: Slugger::unique(Formula::class, $data['name']);
            $formula->position = (int) Formula::query()->max('position') + 1;
            $formula->save();
            $formula->sectors()->sync($this->sectorIds($request->validated('sectors')));
            $this->versions->handle($formula, $request->user());

            return $formula;
        });
        activity('offres')->causedBy($request->user())->performedOn($formula)->log('formula.created');

        return to_route('admin.offers.index', ['secteur' => $request->validated('sectors')[0], 'formule' => $formula->ulid])
            ->with('success', 'Formule créée. Ajoutez maintenant ses éléments.');
    }

    public function update(FormulaRequest $request, Formula $formula): RedirectResponse
    {
        DB::transaction(function () use ($request, $formula) {
            $data = $this->payload($request->validated());
            $data['slug'] = ($data['slug'] ?? null) ?: Slugger::unique(Formula::class, $data['name'], $formula->id);
            $formula->update($data);
            $formula->sectors()->sync($this->sectorIds($request->validated('sectors')));
            $this->versions->handle($formula, $request->user());
        });
        activity('offres')->causedBy($request->user())->performedOn($formula)->log('formula.updated');

        return back()->with('success', 'Formule enregistrée.');
    }

    public function destroy(Request $request, Formula $formula): RedirectResponse
    {
        $formula->delete();
        activity('offres')->causedBy($request->user())->performedOn($formula)->log('formula.deleted');

        return to_route('admin.offers.index', ['secteur' => $request->query('secteur')])->with('success', 'Formule placée dans la corbeille.');
    }

    public function duplicate(Request $request, Formula $formula, DuplicateFormula $action): RedirectResponse
    {
        $copy = $action->handle($formula, $request->user());
        activity('offres')->causedBy($request->user())->performedOn($copy)->withProperties(['from' => $formula->ulid])->log('formula.duplicated');

        return to_route('admin.offers.index', ['secteur' => $request->query('secteur'), 'formule' => $copy->ulid])
            ->with('success', 'Formule dupliquée en brouillon.');
    }

    public function move(Request $request, Formula $formula): RedirectResponse
    {
        $data = $request->validate([
            'direction' => ['required', 'in:up,down'],
            'sector' => ['required', 'string', 'exists:offer_sectors,ulid'],
        ]);
        $sector = Sector::query()->where('ulid', $data['sector'])->firstOrFail();

        DB::transaction(function () use ($sector, $formula, $data) {
            $ordered = $sector->formulas()->ordered()->lockForUpdate()->get()->values();
            $index = $ordered->search(fn (Formula $f) => $f->id === $formula->id);
            $target = $data['direction'] === 'up' ? $index - 1 : $index + 1;
            if ($index === false || ! isset($ordered[$target])) {
                return;
            }
            [$a, $b] = [$ordered[$index], $ordered[$target]];
            [$pa, $pb] = [$a->position, $b->position];
            if ($pa === $pb) {
                $pb = $pa + ($data['direction'] === 'up' ? -1 : 1);
            }
            $a->forceFill(['position' => max(0, $pb)])->save();
            $b->forceFill(['position' => max(0, $pa)])->save();
        });

        return back();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function payload(array $data): array
    {
        unset($data['sectors']);
        $data['installments'] = array_values(array_unique($data['installments'] ?? []));
        $data['show_details'] = (bool) ($data['show_details'] ?? true);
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
