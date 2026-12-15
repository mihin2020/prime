<?php

declare(strict_types=1);

namespace App\Modules\Metier\Http\Controllers\Admin;

use App\Modules\Metier\Models\Charter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

/** Chartes et standards de service (CDC §16.7) : engagements en blocs, versions, diffusion. */
class CharterController
{
    public function create(): Response
    {
        return Inertia::render('Admin/Metier/CharterForm', ['charter' => null]);
    }

    public function edit(Charter $charter): Response
    {
        return Inertia::render('Admin/Metier/CharterForm', ['charter' => ['ulid' => $charter->ulid, 'title' => $charter->title, 'sector' => $charter->sector, 'version' => $charter->version, 'blocks' => $charter->blocks]]);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'sector' => ['nullable', 'string', 'max:120'],
            'blocks' => ['required', 'array', 'min:1', 'max:30'],
            'blocks.*.title' => ['required', 'string', 'max:190'],
            'blocks.*.body' => ['required', 'string', 'max:3000'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $charter = Charter::query()->create(['title' => $data['title'], 'sector' => $data['sector'] ?? null, 'blocks' => $data['blocks'], 'version' => 1]);
        $charter->versions()->create(['version' => 1, 'blocks' => $data['blocks'], 'note' => 'Version initiale']);

        return redirect()->route('admin.metier.charters.show', $charter)->with('success', 'Charte créée (version 1).');
    }

    /** Toute modification des engagements crée une nouvelle version ; les diffusions existantes gardent la leur. */
    public function update(Request $request, Charter $charter): RedirectResponse
    {
        $data = $this->validated($request);
        $changed = $data['blocks'] !== $charter->blocks;
        $version = $changed ? $charter->version + 1 : $charter->version;
        $charter->update(['title' => $data['title'], 'sector' => $data['sector'] ?? null, 'blocks' => $data['blocks'], 'version' => $version]);
        if ($changed) {
            $charter->versions()->create(['version' => $version, 'blocks' => $data['blocks'], 'note' => $data['note'] ?? null]);
        }

        return redirect()->route('admin.metier.charters.show', $charter)->with('success', $changed ? 'Nouvelle version '.$version.' créée.' : 'Charte enregistrée.');
    }

    public function show(Charter $charter): Response
    {
        $charter->load(['versions', 'distributions.acknowledgements']);

        return Inertia::render('Admin/Metier/CharterShow', [
            'charter' => ['ulid' => $charter->ulid, 'title' => $charter->title, 'sector' => $charter->sector, 'version' => $charter->version, 'blocks' => $charter->blocks],
            'versions' => $charter->versions->sortByDesc('version')->map(fn ($v) => ['version' => $v->version, 'note' => $v->note, 'date' => $v->created_at->format('d/m/Y')])->values(),
            'distributions' => $charter->distributions->sortByDesc('id')->map(fn ($d) => [
                'ulid' => $d->ulid, 'organization_name' => $d->organization_name, 'version' => $d->version,
                'link' => URL::signedRoute('metier.charter.show', ['distribution' => $d->ulid]),
                'acknowledgements' => $d->acknowledgements->map(fn ($a) => ['name' => $a->name, 'email' => $a->email, 'at' => $a->acknowledged_at->format('d/m/Y H:i')])->values(),
            ])->values(),
        ]);
    }

    public function distribute(Request $request, Charter $charter): RedirectResponse
    {
        $data = $request->validate([
            'organization_name' => ['required', 'string', 'max:190'],
            'organization_id' => ['nullable', 'integer', 'min:1'],
            'mission_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $charter->distributions()->create($data + ['version' => $charter->version]);

        return back()->with('success', 'Charte diffusée : copiez le lien de consultation.');
    }
}
