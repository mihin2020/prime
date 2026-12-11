<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Services;

use App\Modules\Programmes\Enums\SessionStatus;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Models\CohortAttendance;
use App\Modules\Programmes\Models\CohortEnrollment;
use App\Modules\Programmes\Models\CohortSession;

/**
 * Données de pilotage d'une cohorte, partagées par l'administration et l'espace formateur :
 * séances, inscrits (avec taux de présence et éligibilité) et feuille de présence.
 */
class CohortDashboard
{
    public function __construct(
        private readonly ProgrammePresenter $presenter,
        private readonly AttendanceSheet $sheet,
        private readonly CertificateEligibility $eligibility,
    ) {}

    /** @return array<string, mixed> */
    public function build(Cohort $cohort, ?string $selectedSession, bool $withPrivateLinks): array
    {
        $cohort->load(['programme', 'slots', 'excludedDates']);
        $cohort->loadCount(['enrollments as seats_taken' => fn ($q) => $q->whereIn('status', ['active', 'pending'])]);

        $sessions = CohortSession::query()->where('cohort_id', $cohort->id)->orderBy('starts_at')
            ->withCount(['attendances as present_count' => fn ($q) => $q->where('present', true)])->get();

        $selected = $sessions->firstWhere('ulid', $selectedSession)
            ?? $sessions->filter(fn (CohortSession $s) => $s->starts_at->isPast() && $s->status !== SessionStatus::Cancelled)->last()
            ?? $sessions->first();

        $enrollments = CohortEnrollment::query()->where('cohort_id', $cohort->id)->with('user')->orderByDesc('enrolled_at')->get();

        // Présences par inscrit, en une requête (pas de N+1).
        $countedIds = $sessions->filter(fn (CohortSession $s) => $s->status !== SessionStatus::Cancelled)->pluck('id');
        $presentByUser = CohortAttendance::query()->whereIn('cohort_session_id', $countedIds)->where('present', true)
            ->selectRaw('user_id, count(*) as n')->groupBy('user_id')->pluck('n', 'user_id');
        $total = $countedIds->count();

        return [
            'cohort' => [
                ...$this->presenter->cohort($cohort),
                'programme' => ['ulid' => $cohort->programme->ulid, 'title' => $cohort->programme->title, 'slug' => $cohort->programme->slug, 'price' => $cohort->programme->price],
                'meeting_url' => $withPrivateLinks ? $cohort->meeting_url : null,
                'short_code' => $cohort->short_code,
                'own_price' => $cohort->price,
                'installment_plans' => $cohort->installment_plans ?? [],
                'recording_access_months' => $cohort->recording_access_months,
                'min_attendance_percent' => $cohort->min_attendance_percent,
                'final_validation' => $cohort->final_validation->value,
                'final_min_score' => $cohort->final_min_score,
                'excluded_dates' => $cohort->excludedDates->map(fn ($d) => ['date' => $d->date->format('Y-m-d'), 'reason' => $d->reason])->values(),
            ],
            'sessions' => $sessions->map(fn (CohortSession $s) => [
                ...$this->presenter->session($s),
                'meeting_url' => $withPrivateLinks ? $s->meeting_url : null,
                'recording_url' => $s->recording_url,
                'present_count' => $s->present_count,
            ])->values(),
            'enrollments' => $enrollments->map(function (CohortEnrollment $e) use ($presentByUser, $total, $cohort) {
                $attended = (int) ($presentByUser[$e->user_id] ?? 0);
                $rate = $total > 0 ? round($attended / $total * 100, 1) : 0.0;

                return [
                    'ulid' => $e->ulid,
                    'user' => ['ulid' => $e->user->ulid, 'name' => $e->user->name, 'email' => $e->user->email, 'initials' => $e->user->initials()],
                    'status' => $e->status->value,
                    'status_label' => $e->status->label(),
                    'status_tone' => $e->status->tone(),
                    'source' => $e->source->value,
                    'source_label' => $e->source->label(),
                    'enrolled_at' => ProgrammePresenter::iso($e->enrolled_at),
                    'attended' => $attended,
                    'rate' => $rate,
                    'final_score' => $e->final_score,
                    'final_passed' => $e->final_passed,
                    'eligible' => $this->eligibility->decide($cohort, $e, $rate, $total),
                ];
            })->values(),
            'counted_sessions' => $total,
            'selected_session' => $selected?->ulid,
            'attendance' => $selected ? $this->sheet->rows($selected) : [],
        ];
    }
}
