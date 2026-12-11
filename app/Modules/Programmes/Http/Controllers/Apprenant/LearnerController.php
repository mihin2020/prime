<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Http\Controllers\Apprenant;

use App\Models\User;
use App\Modules\Programmes\Enums\EnrollmentStatus;
use App\Modules\Programmes\Enums\SessionStatus;
use App\Modules\Programmes\Models\CohortAttendance;
use App\Modules\Programmes\Models\CohortEnrollment;
use App\Modules\Programmes\Models\CohortSession;
use App\Modules\Programmes\Services\CertificateEligibility;
use App\Modules\Programmes\Services\ProgrammePresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Espace apprenant : mes cohortes, mes séances, accès au lien de réunion
 * (inscrits actifs, 15 minutes avant le début — COH-05) et aux enregistrements (COH-06).
 */
class LearnerController
{
    public function __construct(
        private readonly ProgrammePresenter $presenter,
        private readonly CertificateEligibility $eligibility,
    ) {}

    public function formations(Request $request): Response
    {
        $enrollments = $this->enrollments($request->user(), withCancelled: true);

        return Inertia::render('Apprenant/Formations', [
            'formations' => $enrollments->where('status', '!=', EnrollmentStatus::Cancelled)->map(function (CohortEnrollment $e) {
                $att = $this->eligibility->attendance($e);
                $next = CohortSession::query()->where('cohort_id', $e->cohort_id)->counted()->where('ends_at', '>=', now())->orderBy('starts_at')->first();
                $c = $e->cohort;

                return [
                    'ulid' => $e->ulid,
                    'title' => $c->programme->title,
                    'badge' => $c->programme->badge,
                    'color' => $c->programme->color,
                    'cohort' => $c->name,
                    'status' => $e->status->value,
                    'status_label' => $e->status->label(),
                    'phase' => $c->ends_on->lt(today()) ? 'done' : ($c->starts_on->gt(today()) ? 'upcoming' : 'running'),
                    'starts_on' => $c->starts_on->format('Y-m-d'),
                    'ends_on' => $c->ends_on->format('Y-m-d'),
                    'slots_label' => $c->slotsLabel(),
                    'attended' => $att['attended'],
                    'held' => $att['held'],
                    'total' => $att['total'],
                    'rate' => $att['rate'],
                    'threshold' => $c->min_attendance_percent,
                    'next_session' => $next ? ProgrammePresenter::iso($next->starts_at) : null,
                    'url' => route('programmes.show', ['programme' => $c->programme->slug, 'cohorte' => $c->ulid]),
                ];
            })->values(),
            'history' => $enrollments->map(fn (CohortEnrollment $e) => [
                'ulid' => $e->ulid,
                'title' => $e->cohort->programme->title.' · '.$e->cohort->name,
                'enrolled_at' => ProgrammePresenter::iso($e->enrolled_at),
                'source_label' => $e->source->label(),
                'status_label' => $e->status->label(),
                'status_tone' => $e->status->tone(),
                'access_until' => $e->cohort->recordingAccessUntil()?->format('Y-m-d'),
            ])->values(),
        ]);
    }

    public function sessions(Request $request): Response
    {
        $user = $request->user();
        $enrollments = $this->enrollments($user)->keyBy('cohort_id');
        $sessions = CohortSession::query()->whereIn('cohort_id', $enrollments->keys())
            ->with('cohort.programme')->orderBy('starts_at')->get();
        $present = CohortAttendance::query()->where('user_id', $user->id)->whereIn('cohort_session_id', $sessions->modelKeys())
            ->where('present', true)->pluck('cohort_session_id')->flip();

        $now = now();
        $rows = $sessions->map(function (CohortSession $s) use ($enrollments, $present, $now) {
            $enrollment = $enrollments->get($s->cohort_id);
            $active = $enrollment?->status === EnrollmentStatus::Active;
            $until = $s->cohort->recordingAccessUntil();
            $recordingAvailable = $active && $s->recording_url && ($until === null || $until->isFuture());

            return [
                ...$this->presenter->session($s),
                'programme' => $s->cohort->programme->title,
                'cohort' => $s->cohort->name,
                'is_past' => $s->ends_at->lt($now),
                // Le lien lui-même n'est jamais envoyé : la route « rejoindre » le délivre au bon moment.
                'can_join' => $active && $s->isJoinable($now) && $s->effectiveMeetingUrl() !== null,
                'join_opens_at' => ProgrammePresenter::iso($s->starts_at->copy()->subMinutes(CohortSession::JOIN_OPENS_MINUTES_BEFORE)),
                'join_url' => $active ? route('apprenant.sessions.join', $s->ulid) : null,
                'recording_url' => $recordingAvailable ? $s->recording_url : null,
                'present' => $present->has($s->id),
            ];
        });

        return Inertia::render('Apprenant/Seances', [
            'upcoming' => $rows->where('is_past', false)->where('status', '!=', SessionStatus::Cancelled->value)->values(),
            'past' => $rows->where('is_past', true)->reverse()->values(),
            'hasPending' => $enrollments->contains(fn (CohortEnrollment $e) => $e->status === EnrollmentStatus::Pending),
        ]);
    }

    /** Redirige vers la réunion si l'apprenant est inscrit actif et que la séance ouvre dans 15 minutes au plus. */
    public function join(Request $request, CohortSession $session): RedirectResponse
    {
        $active = CohortEnrollment::query()->where('cohort_id', $session->cohort_id)
            ->where('user_id', $request->user()->id)->where('status', EnrollmentStatus::Active->value)->exists();
        abort_unless($active, 403, 'Ce lien est réservé aux inscrits de la cohorte.');
        abort_unless($session->isJoinable(), 403, 'Le lien de la séance est disponible 15 minutes avant le début.');

        $url = $session->effectiveMeetingUrl();
        abort_if($url === null, 404, 'Le lien de la séance n’est pas encore renseigné.');

        return redirect()->away($url);
    }

    /** @return Collection<int, CohortEnrollment> */
    private function enrollments(User $user, bool $withCancelled = false): Collection
    {
        return CohortEnrollment::query()->where('user_id', $user->id)
            ->when(! $withCancelled, fn ($q) => $q->where('status', '!=', EnrollmentStatus::Cancelled->value))
            ->with(['cohort.programme', 'cohort.slots'])
            ->orderByDesc('enrolled_at')->get();
    }
}
