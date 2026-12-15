<?php

declare(strict_types=1);

namespace App\Modules\Metier\Http\Controllers\Public;

use App\Modules\Metier\Models\CharterDistribution;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

/** Consultation publique d'une charte par lien signé et accusé de lecture horodaté (CDC §16.7). */
class CharterPublicController
{
    public function show(CharterDistribution $distribution): Response
    {
        $distribution->load(['charter.versions', 'acknowledgements']);
        $version = $distribution->charter->versions->firstWhere('version', $distribution->version);

        return Inertia::render('Public/Metier/Charte', [
            'title' => $distribution->charter->title,
            'organization_name' => $distribution->organization_name,
            'version' => $distribution->version,
            'blocks' => $version?->blocks ?? $distribution->charter->blocks,
            'acknowledged_count' => $distribution->acknowledgements->count(),
            'submit_url' => URL::signedRoute('metier.charter.acknowledge', ['distribution' => $distribution->ulid]),
        ]);
    }

    public function acknowledge(Request $request, CharterDistribution $distribution): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:160'], 'email' => ['required', 'email', 'max:190'], 'accept' => ['accepted']]);
        $distribution->acknowledgements()->firstOrCreate(
            ['email' => mb_strtolower($data['email'])],
            ['name' => $data['name'], 'acknowledged_at' => now(), 'ip' => $request->ip()],
        );

        return redirect(URL::signedRoute('metier.charter.show', ['distribution' => $distribution->ulid]))->with('success', 'Votre adhésion à la charte est enregistrée.');
    }
}
