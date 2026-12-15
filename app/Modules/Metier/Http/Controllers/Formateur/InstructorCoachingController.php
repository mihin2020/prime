<?php

declare(strict_types=1);

namespace App\Modules\Metier\Http\Controllers\Formateur;

use App\Modules\Metier\Models\CoachingProgram;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Espace formateur : programmes de coaching dont je suis le coach (lecture seule). */
class InstructorCoachingController
{
    public function index(Request $request): Response
    {
        $programs = CoachingProgram::query()
            ->where('coach_user_id', $request->user()->id)
            ->with(['sessions' => fn ($q) => $q->orderByDesc('held_on')])
            ->orderByDesc('starts_on')
            ->get();

        return Inertia::render('Formateur/Coaching/Index', [
            'programs' => $programs->map(fn (CoachingProgram $p) => [
                'ulid' => $p->ulid,
                'title' => $p->title,
                'coachee' => $p->coachee_name ?: $p->participants()->pluck('name')->implode(', '),
                'status' => $p->status,
                'starts_on' => $p->starts_on?->format('Y-m-d'),
                'planned' => $p->planned_sessions,
                'held' => $p->sessions->count(),
                'objectives' => $p->objectives,
                'last_summary' => $p->sessions->first()?->shared_summary,
                'last_on' => $p->sessions->first()?->held_on?->format('Y-m-d'),
            ])->values(),
        ]);
    }
}
