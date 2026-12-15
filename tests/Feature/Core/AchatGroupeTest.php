<?php

use App\Core\Events\OrderPaid;
use App\Core\Events\SeatAssigned;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Models\CohortEnrollment;
use Database\Seeders\DatabaseSeeder;

/**
 * Achat de groupe : le responsable paie, mais ce sont les collaborateurs désignés
 * qui sont inscrits, pas lui (événements OrderPaid puis SeatAssigned).
 */
function cohorteOuverte(): Cohort
{
    return Cohort::query()->where('status', 'open')->firstOrFail();
}

it('n’inscrit pas l’acheteur quand la ligne vient d’un achat de groupe', function () {
    $this->seed(DatabaseSeeder::class);
    $cohort = Cohort::query()->orderByDesc('id')->firstOrFail();
    $buyer = userWithRole('organization');

    OrderPaid::dispatch(9001, 'ORDERULID', $buyer->id, [
        ['type' => 'cohort', 'ulid' => $cohort->ulid, 'quantity' => 2, 'order_item_id' => 9001, 'source' => 'org:ABC'],
    ]);

    expect(CohortEnrollment::query()->where('user_id', $buyer->id)->count())->toBe(0);
});

it('inscrit le collaborateur quand sa place est affectée, une seule fois', function () {
    $this->seed(DatabaseSeeder::class);
    $cohort = Cohort::query()->orderByDesc('id')->firstOrFail();
    $member = userWithRole('student');

    SeatAssigned::dispatch($member->id, 'cohort', $cohort->ulid, 9002, 'organisation');
    SeatAssigned::dispatch($member->id, 'cohort', $cohort->ulid, 9002, 'organisation');

    expect(CohortEnrollment::query()->where('user_id', $member->id)->where('cohort_id', $cohort->id)->count())->toBe(1);
});
