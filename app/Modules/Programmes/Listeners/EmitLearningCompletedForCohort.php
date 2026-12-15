<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Listeners;

use App\Core\Events\LearningCompleted;
use App\Core\Modules\ModuleRegistry;
use App\Modules\Programmes\Enums\CohortStatus;
use App\Modules\Programmes\Enums\EnrollmentStatus;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Models\CohortEnrollment;
use App\Modules\Programmes\Models\CohortSession;
use App\Modules\Programmes\Services\CertificateEligibility;

/**
 * Certificat de cohorte (COH-09) : pour chaque inscrit actif éligible (présence ≥ seuil
 * et validation finale), émet LearningCompleted (subjectType « cohort »). Le module
 * Certificats, s'il est actif, délivre alors le certificat ; l'émission répétée est sans effet.
 *
 * Écoute le passage d'une cohorte au statut « Terminée » ; sert aussi à la commande
 * programmes:evaluate-certificates.
 */
class EmitLearningCompletedForCohort
{
    public function __construct(private readonly CertificateEligibility $eligibility) {}

    /** Écouteur de l'événement Eloquent « updated » d'une cohorte. */
    public function handle(Cohort $cohort): void
    {
        if ($cohort->wasChanged('status') && $cohort->status === CohortStatus::Completed
            && app(ModuleRegistry::class)->enabled('programmes')) {
            $this->evaluate($cohort);
        }
    }

    /** @return array{evaluated: int, eligible: int} */
    public function evaluate(Cohort $cohort): array
    {
        $cohort->loadMissing('programme.instructors');
        $programme = $cohort->programme;

        $minutes = CohortSession::query()->where('cohort_id', $cohort->id)->counted()->get(['starts_at', 'ends_at'])
            ->sum(fn (CohortSession $s) => max(0, $s->starts_at->diffInMinutes($s->ends_at)));
        $hours = $minutes > 0 ? round($minutes / 60, 1) : null;
        $instructors = $programme->instructors->pluck('name')->implode(', ');

        $evaluated = 0;
        $eligible = 0;
        CohortEnrollment::query()->with('cohort')->where('cohort_id', $cohort->id)
            ->where('status', EnrollmentStatus::Active->value)
            ->each(function (CohortEnrollment $enrollment) use ($programme, $hours, $instructors, &$evaluated, &$eligible): void {
                $evaluated++;
                if (! $this->eligibility->evaluate($enrollment)['eligible']) {
                    return;
                }
                $eligible++;
                LearningCompleted::dispatch(
                    $enrollment->user_id,
                    'cohort',
                    $enrollment->cohort->ulid,
                    'Certificat « '.$programme->title.' »',
                    $instructors !== '' ? $instructors : null,
                    $hours,
                    $enrollment->final_score !== null ? (float) $enrollment->final_score : null,
                    'certificate',
                );
            });

        return ['evaluated' => $evaluated, 'eligible' => $eligible];
    }
}
