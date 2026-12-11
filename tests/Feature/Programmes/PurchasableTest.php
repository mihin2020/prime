<?php

use App\Core\Contracts\PurchasableResolver;
use App\Modules\Programmes\Enums\CohortStatus;
use App\Modules\Programmes\Enums\EnrollmentSource;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Services\EnrollmentService;

require_once __DIR__.'/helpers.php';

beforeEach(fn () => $this->travelTo('2026-12-15 10:00:00'));

it('est enregistrée comme élément vendable « cohort » au prix de la cohorte sinon du programme', function () {
    $cohort = cohortFixture();
    $found = app(PurchasableResolver::class)->find('cohort', $cohort->ulid);

    expect($found)->toBeInstanceOf(Cohort::class)
        ->and($found->purchasableType())->toBe('cohort')
        ->and($found->purchasablePrice())->toBe(150000)
        ->and($found->isPurchasable(userWithRole('student')))->toBeTrue();

    $cohort->update(['price' => 120000]);
    expect($cohort->fresh()->purchasablePrice())->toBe(120000);
});

it('n’est pas achetable si les inscriptions ne sont pas ouvertes', function () {
    expect(cohortFixture(['status' => CohortStatus::Draft])->isPurchasable())->toBeFalse();
});

it('n’est pas achetable après la date limite d’inscription', function () {
    $cohort = cohortFixture(['enrollment_deadline' => '2027-01-08']);
    expect($cohort->isPurchasable())->toBeTrue();

    $this->travelTo('2027-01-09 08:00:00');
    expect($cohort->fresh()->isPurchasable())->toBeFalse()
        ->and($cohort->fresh()->purchaseBlockReason())->toContain('date limite');
});

it('n’est plus achetable quand la capacité est atteinte et passe en « complet »', function () {
    $cohort = cohortFixture(['capacity' => 1]);
    app(EnrollmentService::class)->enroll($cohort, userWithRole('student'), EnrollmentSource::Site);

    $fresh = $cohort->fresh();
    expect($fresh->seatsLeft())->toBe(0)
        ->and($fresh->status)->toBe(CohortStatus::Full)
        ->and($fresh->isPurchasable(userWithRole('student')))->toBeFalse();
});

it('n’est pas achetable deux fois par le même apprenant', function () {
    $cohort = cohortFixture();
    $student = userWithRole('student');
    app(EnrollmentService::class)->enroll($cohort, $student, EnrollmentSource::Qr);

    expect($cohort->fresh()->isPurchasable($student))->toBeFalse()
        ->and($cohort->fresh()->purchaseBlockReason($student))->toContain('déjà inscrit')
        ->and($cohort->fresh()->isPurchasable(userWithRole('student')))->toBeTrue();
});

it('n’est pas achetable sans tarif ni après le démarrage sauf inscription tardive autorisée', function () {
    $programme = programmeFixture(['price' => null]);
    expect(cohortFixture([], $programme)->isPurchasable())->toBeFalse();

    $cohort = cohortFixture();
    $this->travelTo('2027-01-20 08:00:00');
    expect($cohort->fresh()->isPurchasable())->toBeFalse();
    $cohort->update(['allow_late_enrollment' => true]);
    expect($cohort->fresh()->isPurchasable())->toBeTrue();
});
