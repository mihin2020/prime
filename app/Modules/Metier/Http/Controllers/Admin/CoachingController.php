<?php

declare(strict_types=1);

namespace App\Modules\Metier\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\Metier\Enums\ProgramKind;
use App\Modules\Metier\Models\CoachingProgram;
use App\Modules\Metier\Models\CoachingSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Coaching individuel et programme Leadership (CDC §16.5).
 * Confidentialité stricte : notes du coach visibles du seul coach, notes de la coachée de la seule coachée.
 */
class CoachingController
{
    private const ACTIONS = ['action_plan' => ['nullable', 'array', 'max:20'], 'action_plan.*.label' => ['required', 'string', 'max:255'], 'action_plan.*.due' => ['nullable', 'date'], 'action_plan.*.done' => ['nullable', 'boolean']];

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', 'in:individual,leadership'],
            'title' => ['required', 'string', 'max:190'],
            'coach_user_id' => ['nullable', 'exists:users,id'],
            'coachee_user_id' => ['nullable', 'exists:users,id'],
            'coachee_name' => ['nullable', 'string', 'max:160'],
            'objectives' => ['nullable', 'string', 'max:3000'],
            'planned_sessions' => ['required', 'integer', 'between:1,60'],
            'starts_on' => ['nullable', 'date'],
            'organization_id' => ['nullable', 'integer', 'min:1'],
            'mission_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $program = CoachingProgram::query()->create($data + ['status' => 'active']);

        return redirect()->route('admin.metier.coaching.show', $program)->with('success', 'Parcours créé.');
    }

    public function show(Request $request, CoachingProgram $program): Response
    {
        $program->load(['sessions', 'participants', 'coach']);
        $me = $request->user()->id;
        $isCoach = $program->coach_user_id === $me;
        $isCoachee = $program->coachee_user_id === $me;

        return Inertia::render('Admin/Metier/CoachingShow', [
            'program' => [
                'ulid' => $program->ulid, 'kind' => $program->kind->value, 'kind_label' => $program->kind->label(), 'title' => $program->title,
                'coach' => $program->coach?->name, 'coachee_name' => $program->coachee_name, 'objectives' => $program->objectives,
                'planned_sessions' => $program->planned_sessions, 'status' => $program->status, 'summary' => $program->summary,
                'starts_on' => $program->starts_on?->toDateString(), 'milestones' => $program->milestones ?? [],
            ],
            'is_coach' => $isCoach,
            'participants' => $program->participants->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'email' => $p->email])->values(),
            'sessions' => $program->sessions->sortBy('held_on')->map(fn (CoachingSession $s) => self::sessionData($s, $isCoach, $isCoachee))->values(),
        ]);
    }

    /** @return array<string, mixed> */
    public static function sessionData(CoachingSession $s, bool $isCoach, bool $isCoachee): array
    {
        return [
            'ulid' => $s->ulid, 'held_on' => $s->held_on->toDateString(), 'duration_min' => $s->duration_min, 'shared_summary' => $s->shared_summary,
            'action_plan' => $s->action_plan ?? [],
            'coach_notes' => $isCoach ? $s->coach_notes : null,
            'coachee_notes' => $isCoachee ? $s->coachee_notes : null,
        ];
    }

    public function update(Request $request, CoachingProgram $program): RedirectResponse
    {
        $data = $request->validate([
            'objectives' => ['nullable', 'string', 'max:3000'],
            'status' => ['required', 'in:active,completed'],
            'summary' => ['nullable', 'string', 'max:5000'],
            'milestones' => ['nullable', 'array', 'max:20'],
            'milestones.*.label' => ['required', 'string', 'max:255'],
            'milestones.*.due' => ['nullable', 'date'],
            'milestones.*.done' => ['nullable', 'boolean'],
        ]);
        $program->update($data);

        return back()->with('success', 'Parcours mis à jour.');
    }

    public function addParticipant(Request $request, CoachingProgram $program): RedirectResponse
    {
        abort_unless($program->kind === ProgramKind::Leadership, 422, 'Les participants concernent le programme Leadership.');
        $data = $request->validate(['name' => ['required', 'string', 'max:160'], 'email' => ['nullable', 'email', 'max:190']]);
        $program->participants()->create($data + ['user_id' => isset($data['email']) ? User::query()->where('email', $data['email'])->value('id') : null]);

        return back()->with('success', 'Participante ajoutée à la cohorte.');
    }

    public function removeParticipant(CoachingProgram $program, int $participant): RedirectResponse
    {
        $program->participants()->whereKey($participant)->delete();

        return back()->with('success', 'Participante retirée.');
    }

    public function storeSession(Request $request, CoachingProgram $program): RedirectResponse
    {
        $data = $request->validate([
            'held_on' => ['required', 'date'],
            'duration_min' => ['required', 'integer', 'between:15,480'],
            'shared_summary' => ['nullable', 'string', 'max:5000'],
            'coach_notes' => ['nullable', 'string', 'max:10000'],
            ...self::ACTIONS,
        ]);
        if ($program->coach_user_id !== $request->user()->id) {
            unset($data['coach_notes']); // seul le coach écrit ses notes privées
        }
        $program->sessions()->create($data);

        return back()->with('success', 'Séance enregistrée.');
    }

    public function updateSession(Request $request, CoachingSession $session): RedirectResponse
    {
        $session->load('program');
        $data = $request->validate([
            'shared_summary' => ['nullable', 'string', 'max:5000'],
            'coach_notes' => ['nullable', 'string', 'max:10000'],
            'duration_min' => ['nullable', 'integer', 'between:15,480'],
            ...self::ACTIONS,
        ]);
        if ($session->program->coach_user_id !== $request->user()->id) {
            unset($data['coach_notes']);
        }
        $session->update(array_filter($data, fn ($v) => $v !== null));

        return back()->with('success', 'Séance mise à jour.');
    }
}
