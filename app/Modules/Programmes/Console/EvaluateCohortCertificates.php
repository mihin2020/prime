<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Console;

use App\Core\Modules\ModuleRegistry;
use App\Modules\Programmes\Enums\CohortStatus;
use App\Modules\Programmes\Listeners\EmitLearningCompletedForCohort;
use App\Modules\Programmes\Models\Cohort;
use Illuminate\Console\Command;

/**
 * Évalue les règles de certificat (COH-09) d'une cohorte donnée, ou de toutes les cohortes
 * terminées depuis moins de 120 jours, et émet LearningCompleted pour les éligibles.
 */
class EvaluateCohortCertificates extends Command
{
    protected $signature = 'programmes:evaluate-certificates {cohort? : ULID de la cohorte}';

    protected $description = 'Évalue présence et validation finale des inscrits et déclenche la délivrance des certificats de cohorte';

    public function handle(ModuleRegistry $modules, EmitLearningCompletedForCohort $emitter): int
    {
        if (! $modules->enabled('programmes')) {
            $this->warn('Le module Programmes est désactivé.');

            return self::SUCCESS;
        }

        $ulid = $this->argument('cohort');
        if ($ulid) {
            $cohort = Cohort::query()->where('ulid', $ulid)->first();
            if ($cohort === null) {
                $this->error('Cohorte introuvable.');

                return self::FAILURE;
            }
            $cohorts = collect([$cohort]);
        } else {
            $cohorts = Cohort::query()
                ->where(fn ($q) => $q->where('status', CohortStatus::Completed->value)->orWhereDate('ends_on', '<', today()))
                ->whereDate('ends_on', '>=', today()->subDays(120))
                ->get();
        }

        $evaluated = 0;
        $eligible = 0;
        foreach ($cohorts as $cohort) {
            $stats = $emitter->evaluate($cohort);
            $evaluated += $stats['evaluated'];
            $eligible += $stats['eligible'];
        }

        $this->info("{$evaluated} inscrit(s) évalué(s), {$eligible} éligible(s) au certificat.");

        return self::SUCCESS;
    }
}
