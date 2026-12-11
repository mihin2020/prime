<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Site\Http\Requests\Admin\KeyFigureRequest;
use App\Modules\Site\Models\KeyFigure;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Chiffres clés (compteurs animés des accueils et de la page À propos). */
class KeyFigureController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Site/Figures/Index', [
            'figures' => KeyFigure::query()->orderBy('position')->orderBy('id')->get()->map(fn (KeyFigure $k) => [
                'id' => $k->ulid, 'value' => $k->value, 'suffix' => $k->suffix, 'label' => $k->label,
                'position' => $k->position, 'is_published' => $k->is_published,
            ]),
        ]);
    }

    public function store(KeyFigureRequest $request): RedirectResponse
    {
        $data = $request->validated();
        KeyFigure::query()->create([...$data, 'position' => $data['position'] ?? (int) KeyFigure::query()->max('position') + 1]);

        return back()->with('success', 'Chiffre clé ajouté.');
    }

    public function update(KeyFigureRequest $request, KeyFigure $figure): RedirectResponse
    {
        $data = $request->validated();
        $figure->update([...$data, 'position' => $data['position'] ?? $figure->position]);

        return back()->with('success', 'Chiffre clé mis à jour.');
    }

    public function destroy(KeyFigure $figure): RedirectResponse
    {
        $figure->delete();

        return back()->with('success', 'Chiffre clé supprimé.');
    }
}
