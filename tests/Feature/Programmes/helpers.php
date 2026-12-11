<?php

declare(strict_types=1);

use App\Modules\Programmes\Enums\CohortStatus;
use App\Modules\Programmes\Enums\ProgrammeStatus;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Models\Programme;
use App\Modules\Programmes\Services\SessionGenerator;

/** Fonctions d'aide des tests du module Programmes (chargées par require_once). */
if (! function_exists('programmeFixture')) {
    function programmeFixture(array $attributes = []): Programme
    {
        static $n = 0;
        $n++;

        return Programme::query()->create([
            'title' => 'Créer et faire agréer une mutuelle sociale '.$n,
            'slug' => 'mutuelle-sociale-'.$n,
            'subtitle' => 'Dossier d’agrément complet.',
            'outcomes' => ['Réaliser l’étude de faisabilité'],
            'compliance' => 'Conforme au règlement n°07/2009/CM/UEMOA',
            'price' => 150000,
            'status' => ProgrammeStatus::Published,
            ...$attributes,
        ]);
    }

    /** Cohorte du 11/01 au 02/04/2027, lundi et mercredi 19 h – 20 h GMT, séances générées. */
    function cohortFixture(array $attributes = [], ?Programme $programme = null, array $slots = [[1, '19:00', '20:00'], [3, '19:00', '20:00']]): Cohort
    {
        $programme ??= programmeFixture();
        $cohort = Cohort::query()->create([
            'programme_id' => $programme->id,
            'name' => 'Cohorte janvier 2027',
            'starts_on' => '2027-01-11',
            'ends_on' => '2027-04-02',
            'status' => CohortStatus::Open,
            'installment_plans' => ['full', 'half', 'three'],
            'meeting_url' => 'https://zoom.us/j/123456789',
            ...$attributes,
        ]);
        foreach ($slots as [$day, $start, $end]) {
            $cohort->slots()->create(['weekday' => $day, 'starts_at' => $start, 'ends_at' => $end]);
        }
        app(SessionGenerator::class)->generate($cohort);

        return $cohort->fresh();
    }
}
