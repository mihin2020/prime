<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Services;

use App\Models\User;
use App\Modules\Programmes\Enums\CohortStatus;
use App\Modules\Programmes\Enums\EnrollmentSource;
use App\Modules\Programmes\Enums\EnrollmentStatus;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Models\CohortEnrollment;
use Illuminate\Support\Facades\DB;

/**
 * Inscriptions aux cohortes : création idempotente, annulation, passage en « complet ».
 */
class EnrollmentService
{
    public function enroll(
        Cohort $cohort,
        User $user,
        EnrollmentSource $source,
        ?int $orderItemId = null,
        EnrollmentStatus $status = EnrollmentStatus::Active,
    ): CohortEnrollment {
        $enrollment = DB::transaction(function () use ($cohort, $user, $source, $orderItemId, $status): CohortEnrollment {
            $enrollment = CohortEnrollment::query()
                ->where('cohort_id', $cohort->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($enrollment === null) {
                return CohortEnrollment::query()->create([
                    'cohort_id' => $cohort->id,
                    'user_id' => $user->id,
                    'status' => $status,
                    'source' => $source,
                    'order_item_id' => $orderItemId,
                    'enrolled_at' => now(),
                ]);
            }

            // Déjà actif : rien à faire (idempotence des webhooks rejoués).
            if ($enrollment->status === EnrollmentStatus::Active) {
                if ($orderItemId !== null && $enrollment->order_item_id === null) {
                    $enrollment->forceFill(['order_item_id' => $orderItemId])->save();
                }

                return $enrollment;
            }

            $wasCancelled = $enrollment->status === EnrollmentStatus::Cancelled;
            $enrollment->forceFill([
                'status' => $status,
                'source' => $wasCancelled ? $source : $enrollment->source,
                'order_item_id' => $orderItemId ?? $enrollment->order_item_id,
                'enrolled_at' => $wasCancelled || $enrollment->enrolled_at === null ? now() : $enrollment->enrolled_at,
                'cancelled_at' => null,
            ])->save();

            return $enrollment;
        });

        $this->refreshCapacityStatus($cohort);

        return $enrollment;
    }

    /** Annule l'inscription (remboursement, désistement). Renvoie faux si aucune inscription active. */
    public function cancel(Cohort $cohort, User|int $user, ?int $orderItemId = null): bool
    {
        $userId = $user instanceof User ? $user->id : $user;
        $query = CohortEnrollment::query()->where('cohort_id', $cohort->id)->where('user_id', $userId)
            ->where('status', '!=', EnrollmentStatus::Cancelled->value);
        if ($orderItemId !== null) {
            $query->where(fn ($q) => $q->where('order_item_id', $orderItemId)->orWhereNull('order_item_id'));
        }

        $updated = $query->update(['status' => EnrollmentStatus::Cancelled->value, 'cancelled_at' => now(), 'updated_at' => now()]);
        $this->refreshCapacityStatus($cohort);

        return $updated > 0;
    }

    /** Passe la cohorte en « complet » quand la capacité est atteinte, et la rouvre si une place se libère. */
    public function refreshCapacityStatus(Cohort $cohort): void
    {
        $cohort->refresh();
        if ($cohort->capacity === null) {
            return;
        }
        $left = $cohort->seatsLeft();
        if ($cohort->status === CohortStatus::Open && $left === 0) {
            $cohort->forceFill(['status' => CohortStatus::Full])->save();
        } elseif ($cohort->status === CohortStatus::Full && $left > 0) {
            $cohort->forceFill(['status' => CohortStatus::Open])->save();
        }
    }
}
