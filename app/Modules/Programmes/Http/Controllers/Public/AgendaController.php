<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Http\Controllers\Public;

use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Models\CohortSession;
use App\Modules\Programmes\Services\ProgrammePresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Agenda public des cohortes et séances en direct (CDC §5.1, COH-14). */
class AgendaController
{
    public function __construct(private readonly ProgrammePresenter $presenter) {}

    public function __invoke(Request $request): Response
    {
        $cohorts = Cohort::query()
            ->visibleToPublic()
            ->whereDate('ends_on', '>=', today())
            ->with(['slots', 'programme.instructors', 'sessions' => fn ($q) => $q->counted()])
            ->withSeatsTaken()
            ->orderBy('starts_on')
            ->get();

        $events = $cohorts->flatMap(fn (Cohort $c) => $c->sessions->map(fn (CohortSession $s) => [
            ...$this->presenter->session($s),
            'cohort' => $c->ulid,
            'programme' => $c->programme->title,
            'badge' => $c->programme->badge,
            'url' => route('programmes.show', ['programme' => $c->programme->slug, 'cohorte' => $c->ulid]),
        ]))->sortBy('starts_at')->values();

        return Inertia::render('Public/Agenda', [
            'cohorts' => $cohorts->map(fn (Cohort $c) => [
                ...$this->presenter->cohort($c, $request->user()),
                'programme' => [
                    'ulid' => $c->programme->ulid,
                    'title' => $c->programme->title,
                    'slug' => $c->programme->slug,
                    'badge' => $c->programme->badge,
                    'instructors' => $c->programme->instructors->pluck('name')->values(),
                ],
                'url' => route('programmes.show', ['programme' => $c->programme->slug, 'cohorte' => $c->ulid]),
                'sessions_count' => $c->sessions->count(),
            ])->values(),
            'events' => $events,
        ]);
    }
}
