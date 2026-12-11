<?php

declare(strict_types=1);

namespace App\Modules\Offres\Http\Controllers\Admin;

use App\Modules\Offres\Actions\DuplicateSector;
use App\Modules\Offres\Http\Requests\SectorRequest;
use App\Modules\Offres\Models\Sector;
use App\Modules\Offres\Support\Slugger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** CRUD des secteurs, ordre et duplication (OFF-01, OFF-10). */
class SectorController
{
    public function store(SectorRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $sector = new Sector($data);
        $sector->slug = ($data['slug'] ?? null) ?: Slugger::unique(Sector::class, $data['name']);
        $sector->position = (int) Sector::query()->max('position') + 1;
        $sector->save();
        activity('offres')->causedBy($request->user())->performedOn($sector)->log('sector.created');

        return to_route('admin.offers.index', ['secteur' => $sector->ulid])->with('success', 'Secteur créé.');
    }

    public function update(SectorRequest $request, Sector $sector): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = ($data['slug'] ?? null) ?: Slugger::unique(Sector::class, $data['name'], $sector->id);
        $sector->update($data);
        activity('offres')->causedBy($request->user())->performedOn($sector)->log('sector.updated');

        return to_route('admin.offers.index', ['secteur' => $sector->ulid])->with('success', 'Secteur enregistré.');
    }

    public function destroy(Request $request, Sector $sector): RedirectResponse
    {
        $sector->delete();
        activity('offres')->causedBy($request->user())->performedOn($sector)->log('sector.deleted');

        return to_route('admin.offers.index')->with('success', 'Secteur placé dans la corbeille.');
    }

    public function duplicate(Request $request, Sector $sector, DuplicateSector $action): RedirectResponse
    {
        $copy = $action->handle($sector, $request->user());
        activity('offres')->causedBy($request->user())->performedOn($copy)->withProperties(['from' => $sector->ulid])->log('sector.duplicated');

        return to_route('admin.offers.index', ['secteur' => $copy->ulid])->with('success', 'Secteur dupliqué en brouillon.');
    }

    public function move(Request $request, Sector $sector): RedirectResponse
    {
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        DB::transaction(function () use ($sector, $direction) {
            $ordered = Sector::query()->ordered()->lockForUpdate()->get()->values();
            $index = $ordered->search(fn (Sector $s) => $s->id === $sector->id);
            $target = $direction === 'up' ? $index - 1 : $index + 1;
            if ($index === false || ! isset($ordered[$target])) {
                return;
            }
            $items = $ordered->all();
            [$items[$index], $items[$target]] = [$items[$target], $items[$index]];
            foreach ($items as $position => $s) {
                if ($s->position !== $position) {
                    $s->forceFill(['position' => $position])->save();
                }
            }
        });

        return back();
    }
}
