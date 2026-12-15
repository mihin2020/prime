<?php

declare(strict_types=1);

namespace App\Modules\Cours\Services;

use App\Models\User;
use App\Modules\Cours\Enums\EnrollmentSource;
use App\Modules\Cours\Enums\EnrollmentStatus;
use App\Modules\Cours\Models\Course;
use App\Modules\Cours\Models\CourseEnrollment;
use Illuminate\Support\Facades\DB;

/**
 * Inscriptions aux cours (CDC §8.8) : création idempotente, réactivation, annulation.
 */
class EnrollmentService
{
    public function enroll(Course $course, User $user, EnrollmentSource $source, ?int $orderItemId = null, ?string $bundleUlid = null): CourseEnrollment
    {
        return DB::transaction(function () use ($course, $user, $source, $orderItemId, $bundleUlid): CourseEnrollment {
            $enrollment = CourseEnrollment::query()
                ->where('course_id', $course->id)->where('user_id', $user->id)
                ->lockForUpdate()->first();

            $expires = $course->access_days ? now()->addDays($course->access_days) : null;

            if ($enrollment === null) {
                return CourseEnrollment::query()->create([
                    'course_id' => $course->id,
                    'user_id' => $user->id,
                    'status' => EnrollmentStatus::Active,
                    'source' => $source,
                    'order_item_id' => $orderItemId,
                    'bundle_ulid' => $bundleUlid,
                    'enrolled_at' => now(),
                    'expires_at' => $expires,
                ]);
            }

            // Déjà active et non expirée : rien ne change (webhook rejoué).
            if ($enrollment->isUsable()) {
                return $enrollment;
            }

            // Réactivation (remboursement puis rachat, accès expiré renouvelé) : la progression est conservée.
            $enrollment->forceFill([
                'status' => EnrollmentStatus::Active,
                'source' => $source,
                'order_item_id' => $orderItemId,
                'bundle_ulid' => $bundleUlid,
                'enrolled_at' => now(),
                'expires_at' => $expires,
                'cancelled_at' => null,
            ])->save();

            return $enrollment;
        });
    }

    /** Annule l'inscription liée à une ligne de commande (remboursement, ECO-06). */
    public function cancel(Course $course, int $userId, ?int $orderItemId = null, ?string $bundleUlid = null): bool
    {
        $query = CourseEnrollment::query()->where('course_id', $course->id)->where('user_id', $userId)
            ->where('status', EnrollmentStatus::Active->value);
        if ($bundleUlid !== null) {
            $query->where('bundle_ulid', $bundleUlid);
        } elseif ($orderItemId !== null) {
            $query->where(fn ($q) => $q->where('order_item_id', $orderItemId)->orWhereNull('order_item_id'));
        }

        return $query->update(['status' => EnrollmentStatus::Cancelled->value, 'cancelled_at' => now(), 'updated_at' => now()]) > 0;
    }
}
