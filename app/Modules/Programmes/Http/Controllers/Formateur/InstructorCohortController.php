<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Http\Controllers\Formateur;

use App\Modules\Programmes\Http\Requests\AttendanceRequest;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Models\CohortSession;
use App\Modules\Programmes\Services\AttendanceSheet;
use App\Modules\Programmes\Services\CohortDashboard;
use App\Modules\Programmes\Services\ProgrammePresenter;
use App\Modules\Programmes\Services\SlotFormatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Espace formateur (COH-13) : un formateur ne voit que les cohortes des programmes
 * dont il est formateur (scoping côté serveur).
 */
class InstructorCohortController
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $cohorts = Cohort::query()
            ->whereHas('programme', fn (Builder $q) => $q->taughtBy($user))
            ->with(['programme', 'slots'])
            ->withSeatsTaken()
            ->withCount(['sessions as sessions_count' => fn ($q) => $q->counted()])
            ->orderBy('starts_on')
            ->get();

        $next = CohortSession::query()
            ->whereIn('cohort_id', $cohorts->modelKeys())
            ->counted()
            ->where('ends_at', '>=', now())
            ->with('cohort.programme')
            ->orderBy('starts_at')
            ->limit(5)
            ->get();

        return Inertia::render('Formateur/Cohortes/Index', [
            'cohorts' => $cohorts->map(fn (Cohort $c) => [
                'ulid' => $c->ulid,
                'name' => $c->name,
                'programme' => $c->programme->title,
                'starts_on' => $c->starts_on->format('Y-m-d'),
                'ends_on' => $c->ends_on->format('Y-m-d'),
                'slots_label' => $c->slotsLabel(),
                'seats_taken' => $c->seatsTaken(),
                'sessions_count' => $c->sessions_count,
                'status_label' => $c->status->label(),
                'status_tone' => $c->status->tone(),
            ])->values(),
            'nextSessions' => $next->map(fn (CohortSession $s) => [
                'ulid' => $s->ulid,
                'number' => $s->number,
                'starts_at' => ProgrammePresenter::iso($s->starts_at),
                'programme' => $s->cohort->programme->title,
                'cohort' => $s->cohort->ulid,
                'total' => $cohorts->firstWhere('id', $s->cohort_id)?->sessions_count,
                'seats_taken' => $cohorts->firstWhere('id', $s->cohort_id)?->seatsTaken(),
            ])->values(),
        ]);
    }

    public function show(Request $request, Cohort $cohort, CohortDashboard $dashboard): Response
    {
        abort_unless($cohort->isTaughtBy($request->user()), 403);

        return Inertia::render('Formateur/Cohortes/Show', [
            'dashboard' => $dashboard->build($cohort, (string) $request->query('seance'), true),
            'slotsShort' => SlotFormatter::short($cohort->slots),
        ]);
    }

    public function attendance(AttendanceRequest $request, CohortSession $session, AttendanceSheet $sheet): RedirectResponse
    {
        $session->load('cohort');
        abort_unless($session->cohort->isTaughtBy($request->user()), 403);
        $count = $sheet->record($session, $request->validated('rows'), $request->user());

        return back()->with('success', "Présence enregistrée pour {$count} inscrit(s).");
    }
}
