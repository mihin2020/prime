<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Services;

use App\Models\User;
use App\Modules\Programmes\Enums\EnrollmentStatus;
use App\Modules\Programmes\Models\CohortAttendance;
use App\Modules\Programmes\Models\CohortEnrollment;
use App\Modules\Programmes\Models\CohortSession;
use Illuminate\Support\Facades\DB;

/**
 * Feuille de présence d'une séance (COH-08, LIVE-07) : lecture et saisie manuelle.
 * Seuls les inscrits actifs de la cohorte figurent sur la feuille.
 */
class AttendanceSheet
{
    /** @return list<array{user: string, name: string, email: string, initials: string, present: bool, minutes: ?int, manual: bool}> */
    public function rows(CohortSession $session): array
    {
        $attendances = CohortAttendance::query()->where('cohort_session_id', $session->id)->get()->keyBy('user_id');

        return CohortEnrollment::query()
            ->where('cohort_id', $session->cohort_id)
            ->where('status', EnrollmentStatus::Active->value)
            ->with('user')
            ->get()
            ->sortBy(fn (CohortEnrollment $e) => mb_strtolower($e->user->name))
            ->map(function (CohortEnrollment $e) use ($attendances) {
                $a = $attendances->get($e->user_id);

                return [
                    'user' => $e->user->ulid,
                    'name' => $e->user->name,
                    'email' => $e->user->email,
                    'initials' => $e->user->initials(),
                    'present' => (bool) $a?->present,
                    'minutes' => $a?->minutes,
                    'manual' => (bool) $a?->manual,
                ];
            })->values()->all();
    }

    /**
     * @param  list<array{user: string, present: bool, minutes?: ?int}>  $rows
     * @return int nombre de lignes enregistrées
     */
    public function record(CohortSession $session, array $rows, User $recordedBy): int
    {
        $userIds = CohortEnrollment::query()
            ->where('cohort_enrollments.cohort_id', $session->cohort_id)
            ->where('cohort_enrollments.status', EnrollmentStatus::Active->value)
            ->join('users', 'users.id', '=', 'cohort_enrollments.user_id')
            ->pluck('users.id', 'users.ulid');

        $count = 0;
        DB::transaction(function () use ($rows, $userIds, $session, $recordedBy, &$count): void {
            foreach ($rows as $row) {
                $userId = $userIds->get($row['user']);
                if ($userId === null) {
                    continue; // utilisateur non inscrit à cette cohorte : ignoré
                }
                CohortAttendance::query()->updateOrCreate(
                    ['cohort_session_id' => $session->id, 'user_id' => $userId],
                    ['present' => (bool) $row['present'], 'minutes' => $row['minutes'] ?? null, 'manual' => true, 'recorded_by' => $recordedBy->id],
                );
                $count++;
            }
        });

        return $count;
    }
}
