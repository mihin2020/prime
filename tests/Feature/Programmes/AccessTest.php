<?php

use App\Core\Contracts\PublicFeeds;
use App\Core\Modules\ModuleRegistry;
use App\Modules\Programmes\Enums\EnrollmentSource;
use App\Modules\Programmes\Models\CohortAttendance;
use App\Modules\Programmes\Models\Programme;
use App\Modules\Programmes\Services\CertificateEligibility;
use App\Modules\Programmes\Services\EnrollmentService;

require_once __DIR__.'/helpers.php';

// Pas de build Vite pendant les tests (le manifeste est produit à l'intégration).
beforeEach(fn () => $this->withoutVite());

it('refuse le lien de réunion à un non-inscrit', function () {
    $session = cohortFixture()->sessions()->first();
    $this->travelTo($session->starts_at->copy()->subMinutes(5));

    $this->actingAs(userWithRole('student'))->get(route('apprenant.sessions.join', $session))->assertForbidden();
});

it('refuse le lien plus de 15 minutes avant le début puis l’ouvre à l’inscrit actif', function () {
    $cohort = cohortFixture();
    $student = userWithRole('student');
    app(EnrollmentService::class)->enroll($cohort, $student, EnrollmentSource::Site);
    $session = $cohort->sessions()->first();

    $this->travelTo($session->starts_at->copy()->subMinutes(30));
    $this->actingAs($student)->get(route('apprenant.sessions.join', $session))->assertForbidden();
    $this->actingAs($student)->get(route('apprenant.sessions'))->assertOk()
        ->assertInertia(fn ($page) => $page->component('Apprenant/Seances')->where('upcoming.0.can_join', false)->missing('upcoming.0.meeting_url'));

    $this->travelTo($session->starts_at->copy()->subMinutes(10));
    $this->actingAs($student)->get(route('apprenant.sessions.join', $session))->assertRedirect('https://zoom.us/j/123456789');
});

it('limite l’espace formateur aux cohortes de ses programmes', function () {
    $mine = cohortFixture();
    $other = cohortFixture();
    $trainer = userWithRole('instructor');
    $mine->programme->instructors()->attach($trainer->id);

    $this->actingAs($trainer)->get(route('formateur.cohorts.index'))->assertOk()
        ->assertInertia(fn ($page) => $page->component('Formateur/Cohortes/Index')->has('cohorts', 1)->where('cohorts.0.ulid', $mine->ulid));
    $this->actingAs($trainer)->get(route('formateur.cohorts.show', $mine))->assertOk();
    $this->actingAs($trainer)->get(route('formateur.cohorts.show', $other))->assertForbidden();
    $this->actingAs($trainer)->put(route('formateur.cohorts.attendance', $other->sessions()->first()), ['rows' => []])->assertForbidden();
});

it('permet au formateur de saisir la présence de ses inscrits', function () {
    $cohort = cohortFixture();
    $trainer = userWithRole('instructor');
    $cohort->programme->instructors()->attach($trainer->id);
    $student = userWithRole('student');
    $outsider = userWithRole('student');
    app(EnrollmentService::class)->enroll($cohort, $student, EnrollmentSource::Site);
    $session = $cohort->sessions()->first();

    $this->actingAs($trainer)->put(route('formateur.cohorts.attendance', $session), ['rows' => [
        ['user' => $student->ulid, 'present' => true, 'minutes' => 55],
        ['user' => $outsider->ulid, 'present' => true, 'minutes' => 60],
    ]])->assertRedirect();

    expect(CohortAttendance::query()->count())->toBe(1)
        ->and(CohortAttendance::query()->first()->manual)->toBeTrue();
});

it('calcule l’éligibilité au certificat : 80 % de présence et validation finale', function () {
    $cohort = cohortFixture(['final_validation' => 'project']);
    $student = userWithRole('student');
    $enrollment = app(EnrollmentService::class)->enroll($cohort, $student, EnrollmentSource::Site);
    $sessions = $cohort->sessions()->get();

    foreach ($sessions->take(19) as $s) {
        CohortAttendance::query()->create(['cohort_session_id' => $s->id, 'user_id' => $student->id, 'present' => true, 'manual' => true]);
    }
    $service = app(CertificateEligibility::class);
    expect($service->evaluate($enrollment)['rate'])->toBe(79.2)
        ->and($service->evaluate($enrollment)['eligible'])->toBeFalse();

    CohortAttendance::query()->create(['cohort_session_id' => $sessions[19]->id, 'user_id' => $student->id, 'present' => true, 'manual' => true]);
    $result = $service->evaluate($enrollment->fresh());
    expect($result['attendance_ok'])->toBeTrue()->and($result['final_ok'])->toBeFalse()->and($result['eligible'])->toBeFalse();

    $enrollment->forceFill(['final_passed' => true])->save();
    expect($service->evaluate($enrollment->fresh())['eligible'])->toBeTrue();
});

it('refuse l’administration des programmes sans permission et l’ouvre au super-administrateur', function () {
    $cohort = cohortFixture();
    $this->actingAs(userWithRole('staff'))->get(route('admin.programmes.index'))->assertForbidden();
    $this->actingAs(userWithRole('student'))->get(route('admin.programmes.index'))->assertForbidden();

    $admin = userWithRole('super-admin');
    $this->actingAs($admin)->get(route('admin.programmes.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.programmes.cohorts.show', $cohort))->assertOk()
        ->assertInertia(fn ($page) => $page->component('Admin/Programmes/Cohort')->where('dashboard.counted_sessions', 24));
});

it('crée une cohorte depuis l’administration et génère ses séances', function () {
    $programme = programmeFixture();
    $admin = userWithRole('super-admin');

    $this->actingAs($admin)->post(route('admin.programmes.cohorts.store', $programme), [
        'name' => 'Cohorte mars 2027', 'starts_on' => '2027-03-22', 'ends_on' => '2027-06-09', 'status' => 'open',
        'installment_plans' => ['full', 'three'], 'min_attendance_percent' => 80, 'final_validation' => 'assessment', 'final_min_score' => 60,
        'slots' => [['weekday' => 1, 'starts_at' => '19:00', 'ends_at' => '20:00'], ['weekday' => 3, 'starts_at' => '19:00', 'ends_at' => '20:00']],
        'excluded_dates' => [['date' => '2027-04-05', 'reason' => 'Lundi de Pâques']],
    ])->assertRedirect();

    $cohort = $programme->cohorts()->first();
    expect($cohort->sessions()->count())->toBe(23)->and($cohort->short_code)->not->toBeEmpty();

    $student = userWithRole('student');
    $this->actingAs($admin)->post(route('admin.programmes.enrollments.store', $cohort), ['email' => $student->email])->assertRedirect();
    expect($cohort->enrollments()->first()->source)->toBe(EnrollmentSource::Admin);
});

it('affiche les pages publiques, le QR code, le lien court et les fichiers ICS', function () {
    $cohort = cohortFixture();
    $slug = $cohort->programme->slug;

    $this->get(route('programmes.index'))->assertOk()->assertInertia(fn ($page) => $page->component('Public/Programmes/Index')->has('programmes', 1));
    $this->get(route('programmes.show', $slug))->assertOk()
        ->assertInertia(fn ($page) => $page->component('Public/Programmes/Show')->where('selected', $cohort->ulid)->has('sessions', 24));
    $this->get(route('agenda'))->assertOk()->assertInertia(fn ($page) => $page->component('Public/Agenda')->has('events', 24));

    $this->get(route('programmes.qr', ['programme' => $slug, 'cohort' => $cohort->ulid, 'format' => 'png']))->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->get(route('programmes.qr', ['programme' => $slug, 'cohort' => $cohort->ulid, 'format' => 'svg']))->assertOk()->assertHeader('Content-Type', 'image/svg+xml');

    $this->get(route('programmes.short', $cohort->short_code))
        ->assertRedirect(route('programmes.show', ['programme' => $slug, 'cohorte' => $cohort->ulid]))
        ->assertSessionHas('programmes.source', 'qr');

    $ics = $this->get(route('programmes.cohort.ics', ['programme' => $slug, 'cohort' => $cohort->ulid]))->assertOk();
    expect(substr_count($ics->getContent(), 'BEGIN:VEVENT'))->toBe(24)->and($ics->getContent())->not->toContain('zoom.us');
    $this->get(route('programmes.session.ics', $cohort->sessions()->first()))->assertOk()->assertHeader('Content-Type', 'text/calendar; charset=utf-8');
});

it('masque un programme en brouillon et une cohorte en brouillon au public', function () {
    $draft = programmeFixture(['status' => 'draft']);
    $this->get(route('programmes.show', $draft->slug))->assertNotFound();

    $cohort = cohortFixture(['status' => 'draft']);
    $this->get(route('programmes.qr', ['programme' => $cohort->programme->slug, 'cohort' => $cohort->ulid, 'format' => 'svg']))->assertNotFound();
});

it('répond 404 et ne fournit aucun flux quand le module est désactivé', function () {
    cohortFixture();
    expect(app(PublicFeeds::class)->get('programmes.featured'))->toHaveCount(1);

    // Les modules qui dépendent de Programmes doivent être désactivés d'abord.
    foreach (['liveclass'] as $dependent) {
        app(ModuleRegistry::class)->disable($dependent);
    }
    app(ModuleRegistry::class)->disable('programmes');

    $this->get('/certificats')->assertNotFound();
    $this->get('/agenda')->assertNotFound();
    $this->actingAs(userWithRole('student'))->get('/apprenant/formations')->assertNotFound();
    expect(app(PublicFeeds::class)->get('programmes.featured'))->toBe([])
        ->and(app(PublicFeeds::class)->get('cohorts.upcoming'))->toBe([]);
});

it('affiche mes formations avec la progression en séances suivies', function () {
    $cohort = cohortFixture();
    $student = userWithRole('student');
    app(EnrollmentService::class)->enroll($cohort, $student, EnrollmentSource::Qr);

    $this->actingAs($student)->get(route('apprenant.formations'))->assertOk()
        ->assertInertia(fn ($page) => $page->component('Apprenant/Formations')->has('formations', 1)->where('formations.0.total', 24)->where('history.0.source_label', 'QR code'));
});

it('crée et modifie un programme depuis l’administration', function () {
    $admin = userWithRole('super-admin');
    $trainer = userWithRole('instructor');

    $this->actingAs($admin)->get(route('admin.programmes.create'))->assertOk();
    $this->actingAs($admin)->post(route('admin.programmes.store'), [
        'title' => 'Fondamentaux de la protection sociale et CSU',
        'status' => 'published',
        'sectors' => ['Protection sociale et CSU'],
        'outcomes' => ['Savoir qui est couvert et pourquoi', ''],
        'weekly_content' => [['week' => '1', 'sessions' => 'Mar. 23 et jeu. 25 mars', 'theme' => 'Notions clés']],
        'price' => 150000,
        'instructors' => [$trainer->ulid],
    ])->assertRedirect();

    $programme = Programme::query()->where('slug', 'fondamentaux-de-la-protection-sociale-et-csu')->firstOrFail();
    expect($programme->outcomes)->toBe(['Savoir qui est couvert et pourquoi'])
        ->and($programme->instructors()->count())->toBe(1);

    $this->actingAs($admin)->get(route('admin.programmes.edit', $programme))->assertOk();
    $this->actingAs($admin)->put(route('admin.programmes.update', $programme), ['title' => 'Protection sociale et CSU', 'slug' => $programme->slug, 'status' => 'draft'])->assertRedirect();
    expect($programme->fresh()->title)->toBe('Protection sociale et CSU')->and($programme->instructors()->count())->toBe(0);
});
