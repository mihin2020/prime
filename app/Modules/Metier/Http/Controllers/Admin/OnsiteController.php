<?php

declare(strict_types=1);

namespace App\Modules\Metier\Http\Controllers\Admin;

use App\Modules\Metier\Models\OnsiteParticipant;
use App\Modules\Metier\Models\OnsiteSession;
use App\Modules\Metier\Services\Reports;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Sessions en présentiel et team building (CDC §16.6) : inscription, émargement, attestation. */
class OnsiteController
{
    public function store(Request $request): RedirectResponse
    {
        $session = OnsiteSession::query()->create($this->validated($request));

        return redirect()->route('admin.metier.onsite.show', $session)->with('success', 'Session créée.');
    }

    public function update(Request $request, OnsiteSession $session): RedirectResponse
    {
        $session->update($this->validated($request));

        return back()->with('success', 'Session mise à jour.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'kind' => ['required', 'in:training,team_building'],
            'location' => ['required', 'string', 'max:190'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'capacity' => ['required', 'integer', 'between:1,500'],
            'facilitator' => ['nullable', 'string', 'max:160'],
            'agenda' => ['nullable', 'string', 'max:5000'],
            'organization_id' => ['nullable', 'integer', 'min:1'],
            'mission_id' => ['nullable', 'integer', 'min:1'],
        ]);
    }

    public function show(OnsiteSession $session): Response
    {
        $session->load('participants');

        return Inertia::render('Admin/Metier/OnsiteShow', [
            'session' => [
                'ulid' => $session->ulid, 'title' => $session->title, 'kind' => $session->kind, 'location' => $session->location,
                'starts_at' => $session->starts_at->format('Y-m-d\TH:i'), 'ends_at' => $session->ends_at?->format('Y-m-d\TH:i'),
                'capacity' => $session->capacity, 'facilitator' => $session->facilitator, 'agenda' => $session->agenda,
            ],
            'participants' => $session->participants->map(fn ($p) => ['ulid' => $p->ulid, 'name' => $p->name, 'email' => $p->email, 'signed_at' => $p->signed_at?->format('d/m/Y H:i')])->values(),
        ]);
    }

    public function addParticipant(Request $request, OnsiteSession $session): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:160'], 'email' => ['nullable', 'email', 'max:190']]);
        if ($session->participants()->count() >= $session->capacity) {
            return back()->withErrors(['name' => 'Capacité atteinte ('.$session->capacity.' places).']);
        }
        if (! empty($data['email']) && $session->participants()->where('email', $data['email'])->exists()) {
            return back()->withErrors(['email' => 'Cette personne est déjà inscrite.']);
        }
        $session->participants()->create($data);

        return back()->with('success', 'Participant inscrit.');
    }

    public function removeParticipant(OnsiteParticipant $participant): RedirectResponse
    {
        $participant->delete();

        return back()->with('success', 'Participant retiré.');
    }

    /** Émargement : coche ou décoche la case de présence (horodatée). */
    public function sign(OnsiteParticipant $participant): RedirectResponse
    {
        $participant->update(['signed_at' => $participant->signed_at ? null : now()]);

        return back();
    }

    public function sheet(OnsiteSession $session)
    {
        return Reports::attendance($session)->stream('emargement-'.$session->ulid.'.pdf');
    }

    public function certificate(OnsiteParticipant $participant)
    {
        abort_if($participant->signed_at === null, 404, 'Aucune présence signée.');
        $participant->load('session');

        return Reports::certificate($participant->session, $participant)->stream('attestation-'.$participant->ulid.'.pdf');
    }
}
