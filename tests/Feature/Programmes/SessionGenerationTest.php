<?php

use App\Modules\Programmes\Enums\SessionStatus;
use App\Modules\Programmes\Models\CohortSession;
use App\Modules\Programmes\Services\SessionGenerator;
use Carbon\CarbonImmutable;

require_once __DIR__.'/helpers.php';

it('génère 24 séances du 11 janvier au 2 avril 2027, lundi et mercredi', function () {
    $cohort = cohortFixture();
    $sessions = $cohort->sessions()->get();

    expect($sessions)->toHaveCount(24)
        ->and($sessions->first()->starts_at->format('Y-m-d H:i'))->toBe('2027-01-11 19:00')
        ->and($sessions->first()->ends_at->format('H:i'))->toBe('20:00')
        ->and($sessions->last()->starts_at->format('Y-m-d'))->toBe('2027-03-31')
        ->and($sessions->pluck('number')->all())->toBe(range(1, 24));
});

it('exclut les dates choisies et ignore une exclusion hors créneau', function () {
    $cohort = cohortFixture();
    $cohort->excludedDates()->create(['date' => '2027-03-29', 'reason' => 'Lundi de Pâques']);
    $cohort->excludedDates()->create(['date' => '2027-01-13', 'reason' => 'Congé']);
    $cohort->excludedDates()->create(['date' => '2027-01-15', 'reason' => 'Vendredi sans séance']);

    $count = app(SessionGenerator::class)->generate($cohort->fresh());

    expect($count)->toBe(22)
        ->and(CohortSession::query()->where('cohort_id', $cohort->id)->whereDate('starts_at', '2027-03-29')->exists())->toBeFalse();
});

it('régénère sans doublon et conserve les séances existantes', function () {
    $cohort = cohortFixture();
    $before = $cohort->sessions()->pluck('ulid')->all();

    expect(app(SessionGenerator::class)->generate($cohort))->toBe(24)
        ->and($cohort->sessions()->pluck('ulid')->all())->toBe($before);
});

it('reporte une séance en gardant sa durée et sans la recréer à la régénération', function () {
    $cohort = cohortFixture();
    $session = $cohort->sessions()->first();

    app(SessionGenerator::class)->reschedule($session, CarbonImmutable::parse('2027-01-12 18:00', 'UTC'));
    $session->refresh();

    expect($session->status)->toBe(SessionStatus::Postponed)
        ->and($session->starts_at->format('Y-m-d H:i'))->toBe('2027-01-12 18:00')
        ->and($session->ends_at->format('H:i'))->toBe('19:00')
        ->and($session->original_starts_at->format('Y-m-d H:i'))->toBe('2027-01-11 19:00')
        ->and(app(SessionGenerator::class)->generate($cohort->fresh()))->toBe(24);
});
