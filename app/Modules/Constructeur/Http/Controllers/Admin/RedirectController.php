<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Constructeur\Models\Redirect;
use App\Modules\Constructeur\Support\BlockSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Redirections 301/302 (CMS-03) avec détection des boucles. */
class RedirectController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Constructeur/Redirects/Index', [
            'redirects' => Redirect::query()->orderBy('from_path')->get(['id', 'from_path', 'to_path', 'status_code', 'hits']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'from_path' => ['required', 'string', 'max:190', 'starts_with:/'],
            'to_path' => ['required', 'string', 'max:500'],
            'status_code' => ['required', Rule::in([301, 302])],
        ], ['from_path.starts_with' => 'L’ancienne adresse doit commencer par /.'], ['from_path' => 'ancienne adresse', 'to_path' => 'nouvelle adresse', 'status_code' => 'type']);

        $from = Redirect::normalize($data['from_path']);
        $to = BlockSanitizer::safeUrl($data['to_path']);
        if ($to === '' || str_starts_with($to, 'mailto:') || str_starts_with($to, 'tel:')) {
            throw ValidationException::withMessages(['to_path' => 'Destination invalide : utilisez un chemin commençant par / ou une adresse http(s).']);
        }
        if (Redirect::query()->where('from_path', $from)->exists()) {
            throw ValidationException::withMessages(['from_path' => 'Une redirection existe déjà pour cette adresse.']);
        }
        if (str_starts_with($from, '/admin') || $from === '/') {
            throw ValidationException::withMessages(['from_path' => 'Cette adresse ne peut pas être redirigée.']);
        }
        if (Redirect::wouldLoop($from, $to)) {
            throw ValidationException::withMessages(['to_path' => 'Cette redirection créerait une boucle.']);
        }

        Redirect::query()->create(['from_path' => $from, 'to_path' => $to, 'status_code' => (int) $data['status_code']]);

        return back()->with('success', 'Redirection ajoutée.');
    }

    public function destroy(Redirect $redirect): RedirectResponse
    {
        $redirect->delete();

        return back()->with('success', 'Redirection supprimée.');
    }
}
