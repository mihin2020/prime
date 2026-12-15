<?php

declare(strict_types=1);

namespace App\Modules\Metier\Http\Controllers\Public;

use App\Modules\Metier\Http\Controllers\Admin\CoachingController;
use App\Modules\Metier\Models\CoachingProgram;
use App\Modules\Metier\Models\CoachingSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Espace de la coachée : ses parcours, ses notes privées (invisibles du coach) et son plan d'action. */
class CoacheeController
{
    public function index(Request $request): Response
    {
        $me = $request->user()->id;
        $programs = CoachingProgram::query()
            ->where(fn ($q) => $q->where('coachee_user_id', $me)->orWhereHas('participants', fn ($p) => $p->where('user_id', $me)))
            ->with(['sessions', 'coach'])->orderByDesc('id')->get();

        return Inertia::render('Public/Metier/MonCoaching', ['programs' => $programs->map(fn (CoachingProgram $p) => [
            'ulid' => $p->ulid, 'title' => $p->title, 'kind_label' => $p->kind->label(), 'coach' => $p->coach?->name, 'objectives' => $p->objectives,
            'summary' => $p->summary, 'milestones' => $p->milestones ?? [], 'writable' => $p->coachee_user_id === $me,
            'sessions' => $p->sessions->sortBy('held_on')->map(fn (CoachingSession $s) => CoachingController::sessionData($s, false, $p->coachee_user_id === $me))->values(),
        ])->values()]);
    }

    public function update(Request $request, CoachingSession $session): RedirectResponse
    {
        $session->load('program');
        abort_unless($session->program->coachee_user_id === $request->user()->id, 403);
        $data = $request->validate(['coachee_notes' => ['nullable', 'string', 'max:10000'], 'action_plan' => ['nullable', 'array', 'max:20'], 'action_plan.*.label' => ['required', 'string', 'max:255'], 'action_plan.*.due' => ['nullable', 'date'], 'action_plan.*.done' => ['nullable', 'boolean']]);
        $session->update($data);

        return back()->with('success', 'Enregistré.');
    }
}
