<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Http\Controllers\Public;

use App\Modules\Programmes\Enums\CohortStatus;
use App\Modules\Programmes\Enums\EnrollmentSource;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Models\Programme;
use App\Modules\Programmes\Services\ProgrammeFeeds;
use App\Modules\Programmes\Services\ProgrammePresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Pages publiques /certificats et /certificats/{slug} (CDC §5.1, COH-14). */
class ProgrammeController
{
    public function __construct(
        private readonly ProgrammePresenter $presenter,
        private readonly ProgrammeFeeds $feeds,
    ) {}

    public function index(): Response
    {
        $programmes = Programme::query()->published()->with('instructors')
            ->orderByDesc('is_featured')->orderBy('position')->orderBy('title')->get();
        $next = $this->feeds->nextCohorts($programmes);

        return Inertia::render('Public/Programmes/Index', [
            'programmes' => $programmes->map(fn (Programme $p) => [
                ...$this->presenter->programmeSummary($p, $next->get($p->id)),
                'outcomes' => array_slice($p->outcomes ?? [], 0, 3),
                'instructors' => $p->instructors->map(fn ($u) => $this->presenter->instructor($u))->values(),
            ])->values(),
        ]);
    }

    public function show(Request $request, Programme $programme): Response
    {
        $user = $request->user();
        abort_unless($programme->isPublished() || $user?->can('programmes.programme.view'), 404);

        $programme->load('instructors');
        $cohorts = Cohort::query()
            ->where('programme_id', $programme->id)
            ->whereIn('status', CohortStatus::publicValues())
            ->whereDate('ends_on', '>=', today())
            ->with(['slots', 'programme'])
            ->withSeatsTaken()
            ->orderBy('starts_on')
            ->get();

        $selected = $cohorts->firstWhere('ulid', (string) $request->query('cohorte'))
            ?? $cohorts->first(fn (Cohort $c) => $c->status === CohortStatus::Open)
            ?? $cohorts->first();

        $sessions = $selected
            ? $selected->sessions()->get()->map(fn ($s) => $this->presenter->session($s))->values()
            : collect();

        // Source d'inscription mesurée (COH-10) : mémorisée par le lien court / QR code, sinon « site ».
        $source = EnrollmentSource::tryFrom((string) $request->session()->get('programmes.source'))?->value
            ?? (in_array($request->query('source'), ['whatsapp', 'link'], true) ? $request->query('source') : EnrollmentSource::Site->value);

        return Inertia::render('Public/Programmes/Show', [
            'programme' => [
                ...$this->presenter->programmeSummary($programme, $selected),
                'outcomes' => $programme->outcomes ?? [],
                'weekly_content' => $programme->weekly_content ?? [],
                'tools' => $programme->tools ?? [],
                'prerequisites' => $programme->prerequisites,
                'instructors' => $programme->instructors->map(fn ($u) => $this->presenter->instructor($u))->values(),
                'is_published' => $programme->isPublished(),
            ],
            'cohorts' => $cohorts->map(fn (Cohort $c) => $this->presenter->cohort($c, $user))->values(),
            'selected' => $selected?->ulid,
            'sessions' => $sessions,
            'source' => $source,
        ]);
    }
}
