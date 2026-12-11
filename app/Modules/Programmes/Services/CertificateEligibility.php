<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Services;

use App\Modules\Programmes\Enums\FinalValidation;
use App\Modules\Programmes\Enums\SessionStatus;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Models\CohortAttendance;
use App\Modules\Programmes\Models\CohortEnrollment;
use App\Modules\Programmes\Models\CohortSession;

/**
 * Règle de certificat (COH-09) : taux de présence minimal + validation finale éventuelle.
 * Le module Certificats appellera evaluate() pour décider entre certificat et attestation.
 */
class CertificateEligibility
{
    /**
     * @return array{total: int, held: int, attended: int, rate: float}
     *                                                                  total = séances non annulées de la cohorte, held = séances déjà passées,
     *                                                                  attended = séances où l'inscrit est présent, rate = attended / total en %.
     */
    public function attendance(CohortEnrollment $enrollment): array
    {
        $sessionIds = CohortSession::query()->where('cohort_id', $enrollment->cohort_id)->counted()->pluck('id');
        $total = $sessionIds->count();
        $held = CohortSession::query()->where('cohort_id', $enrollment->cohort_id)->counted()
            ->where(fn ($q) => $q->where('status', SessionStatus::Completed->value)->orWhere('ends_at', '<', now()))->count();
        $attended = CohortAttendance::query()->whereIn('cohort_session_id', $sessionIds)
            ->where('user_id', $enrollment->user_id)->where('present', true)->count();

        return [
            'total' => $total,
            'held' => $held,
            'attended' => $attended,
            'rate' => $total > 0 ? round($attended / $total * 100, 1) : 0.0,
        ];
    }

    /**
     * @return array{rate: float, threshold: int, attendance_ok: bool, final_validation: string, final_ok: bool, eligible: bool, reasons: list<string>}
     */
    public function evaluate(CohortEnrollment $enrollment): array
    {
        $enrollment->loadMissing('cohort');
        $cohort = $enrollment->cohort;
        $attendance = $this->attendance($enrollment);
        $threshold = $cohort->min_attendance_percent;
        $attendanceOk = $attendance['total'] > 0 && $attendance['rate'] >= $threshold;

        $finalOk = $this->finalValidationPassed($cohort, $enrollment);

        $reasons = [];
        if (! $attendanceOk) {
            $reasons[] = "Présence de {$attendance['rate']} % inférieure au seuil de {$threshold} %.";
        }
        if (! $finalOk) {
            $reasons[] = $cohort->final_validation === FinalValidation::Assessment
                ? 'Évaluation finale non validée (note minimale : '.($cohort->final_min_score ?? 0).' %).'
                : 'Projet final non validé.';
        }

        return [
            'rate' => $attendance['rate'],
            'threshold' => $threshold,
            'attendance_ok' => $attendanceOk,
            'final_validation' => $cohort->final_validation->value,
            'final_ok' => $finalOk,
            'eligible' => $enrollment->isActive() && $attendanceOk && $finalOk,
            'reasons' => $reasons,
        ];
    }

    /** Validation finale réussie (ou non exigée). */
    public function finalValidationPassed(Cohort $cohort, CohortEnrollment $enrollment): bool
    {
        return match ($cohort->final_validation) {
            FinalValidation::None => true,
            FinalValidation::Assessment => $enrollment->final_score !== null && $enrollment->final_score >= ($cohort->final_min_score ?? 0),
            FinalValidation::Project => $enrollment->final_passed === true,
        };
    }

    /** Décision à partir d’un taux déjà calculé (évite une requête par inscrit dans les listes). */
    public function decide(Cohort $cohort, CohortEnrollment $enrollment, float $rate, int $total): bool
    {
        return $enrollment->isActive() && $total > 0 && $rate >= $cohort->min_attendance_percent && $this->finalValidationPassed($cohort, $enrollment);
    }
}
