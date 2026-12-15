<?php

declare(strict_types=1);

namespace App\Modules\Cours\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Vérifie qu'un utilisateur a une inscription active à une cohorte, sans dépendre du
 * module Programmes (MOD-09) : lecture directe des tables `cohort_enrollments` et
 * `cohorts` (jointure sur `cohorts.ulid`), uniquement si ces tables existent.
 *
 * Contrat attendu des tables (module Programmes) :
 *  - cohorts(id, ulid, deleted_at)
 *  - cohort_enrollments(cohort_id, user_id, status) avec status = 'active'
 * Sans ces tables (module absent), aucun accès par cohorte n'est accordé.
 */
class CohortAccess
{
    public function available(): bool
    {
        return Schema::hasTable('cohort_enrollments') && Schema::hasTable('cohorts');
    }

    public function hasActiveEnrollment(int $userId, string $cohortUlid): bool
    {
        if (! $this->available()) {
            return false;
        }

        $query = DB::table('cohort_enrollments')
            ->join('cohorts', 'cohorts.id', '=', 'cohort_enrollments.cohort_id')
            ->where('cohorts.ulid', $cohortUlid)
            ->where('cohort_enrollments.user_id', $userId)
            ->where('cohort_enrollments.status', 'active');

        if (Schema::hasColumn('cohorts', 'deleted_at')) {
            $query->whereNull('cohorts.deleted_at');
        }

        return $query->exists();
    }

    /** Libellé de la cohorte (pour l'affichage), ou null si introuvable. */
    public function cohortName(string $cohortUlid): ?string
    {
        if (! Schema::hasTable('cohorts') || ! Schema::hasColumn('cohorts', 'name')) {
            return null;
        }

        $name = DB::table('cohorts')->where('ulid', $cohortUlid)->value('name');

        return $name === null ? null : (string) $name;
    }
}
