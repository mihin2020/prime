<?php

use App\Core\Events\OrderPaid;
use App\Core\Events\OrderRefunded;
use App\Modules\Programmes\Enums\EnrollmentSource;
use App\Modules\Programmes\Enums\EnrollmentStatus;
use App\Modules\Programmes\Models\CohortEnrollment;

require_once __DIR__.'/helpers.php';

it('inscrit l’acheteur quand la commande est payée, de façon idempotente', function () {
    $cohort = cohortFixture();
    $student = userWithRole('student');
    $items = [
        ['type' => 'cohort', 'ulid' => $cohort->ulid, 'quantity' => 1, 'order_item_id' => 41],
        ['type' => 'course', 'ulid' => '01AAAAAAAAAAAAAAAAAAAAAAAA', 'quantity' => 1, 'order_item_id' => 42],
    ];

    event(new OrderPaid(7, '01ORDER0000000000000000000', $student->id, $items));
    event(new OrderPaid(7, '01ORDER0000000000000000000', $student->id, $items));

    $enrollments = CohortEnrollment::query()->where('user_id', $student->id)->get();
    expect($enrollments)->toHaveCount(1)
        ->and($enrollments->first()->status)->toBe(EnrollmentStatus::Active)
        ->and($enrollments->first()->order_item_id)->toBe(41)
        ->and($enrollments->first()->source)->toBe(EnrollmentSource::Site);
});

it('reprend la source transmise par le panier', function () {
    $cohort = cohortFixture();
    $student = userWithRole('student');
    event(new OrderPaid(8, '01ORDER0000000000000000001', $student->id, [['type' => 'cohort', 'ulid' => $cohort->ulid, 'quantity' => 1, 'order_item_id' => 50, 'source' => 'qr']]));

    expect(CohortEnrollment::query()->where('user_id', $student->id)->first()->source)->toBe(EnrollmentSource::Qr);
});

it('annule l’inscription au remboursement puis la réactive à un nouveau paiement', function () {
    $cohort = cohortFixture();
    $student = userWithRole('student');
    $items = [['type' => 'cohort', 'ulid' => $cohort->ulid, 'quantity' => 1, 'order_item_id' => 60]];

    event(new OrderPaid(9, '01ORDER0000000000000000002', $student->id, $items));
    event(new OrderRefunded(9, $student->id, $items));
    expect(CohortEnrollment::query()->where('user_id', $student->id)->first()->status)->toBe(EnrollmentStatus::Cancelled);

    event(new OrderPaid(10, '01ORDER0000000000000000003', $student->id, [['type' => 'cohort', 'ulid' => $cohort->ulid, 'quantity' => 1, 'order_item_id' => 61]]));
    expect(CohortEnrollment::query()->where('user_id', $student->id)->count())->toBe(1)
        ->and(CohortEnrollment::query()->where('user_id', $student->id)->first()->status)->toBe(EnrollmentStatus::Active);
});
