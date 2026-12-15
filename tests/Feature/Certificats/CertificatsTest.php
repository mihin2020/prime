<?php

use App\Core\Events\LearningCompleted;
use App\Core\Modules\ModuleRegistry;
use App\Modules\Certificats\CertificatsServiceProvider;
use App\Modules\Certificats\Database\Seeders\CertificatsDemoSeeder;
use App\Modules\Certificats\Models\Certificate;
use App\Modules\Certificats\Models\CertificateTemplate;
use App\Modules\Certificats\Notifications\CertificateIssuedNotification;
use App\Modules\Certificats\Services\CertificateRenderer;
use App\Modules\Programmes\Enums\EnrollmentSource;
use App\Modules\Programmes\Enums\SessionStatus;
use App\Modules\Programmes\Models\CohortAttendance;
use App\Modules\Programmes\Models\CohortSession;
use App\Modules\Programmes\Services\EnrollmentService;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/../Programmes/helpers.php';

beforeEach(function () {
    Storage::fake('local');
    Notification::fake();
});

function completeCourse(int $userId, string $subject = '01JCOURSE0000000000000000AA', string $title = 'Introduction à la protection sociale'): void
{
    LearningCompleted::dispatch($userId, 'course', $subject, $title, 'Aissata Aisha BELEM', 6.0, 88.0, 'certificate');
}

it('délivre un seul certificat même si LearningCompleted est émis deux fois', function () {
    $student = userWithRole('student');

    completeCourse($student->id);
    completeCourse($student->id);

    expect(Certificate::query()->count())->toBe(1);
    $c = Certificate::query()->first();
    expect($c->holder_name)->toBe($student->name)
        ->and($c->title)->toBe('Introduction à la protection sociale')
        ->and($c->verification_code)->toHaveLength(10)
        ->and($c->number)->toBe('PRA-CERT-'.now()->year.'-00001');
    Notification::assertSentToTimes($student, CertificateIssuedNotification::class, 1);
});

it('numérote les certificats de façon continue', function () {
    $a = userWithRole('student');
    $b = userWithRole('student');
    completeCourse($a->id, '01JCOURSE0000000000000000A1');
    completeCourse($b->id, '01JCOURSE0000000000000000A1');
    completeCourse($a->id, '01JCOURSE0000000000000000A2');

    $year = now()->year;
    expect(Certificate::query()->orderBy('id')->pluck('number')->all())->toBe([
        "PRA-CERT-{$year}-00001", "PRA-CERT-{$year}-00002", "PRA-CERT-{$year}-00003",
    ]);
});

it('génère un PDF valide stocké sur le disque privé', function () {
    $student = userWithRole('student');
    completeCourse($student->id);
    $c = Certificate::query()->first();

    expect($c->pdf_path)->not->toBeNull();
    Storage::disk('local')->assertExists($c->pdf_path);
    expect(substr(app(CertificateRenderer::class)->contents($c), 0, 4))->toBe('%PDF');

    $response = $this->actingAs($student)->get(route('apprenant.certificates.download', $c))->assertOk();
    expect(substr($response->getContent(), 0, 4))->toBe('%PDF');
});

it('refuse le téléchargement à un autre utilisateur', function () {
    $owner = userWithRole('student');
    completeCourse($owner->id);
    $c = Certificate::query()->first();

    $this->actingAs(userWithRole('student'))->get(route('apprenant.certificates.download', $c))->assertNotFound();
});

it('affiche un certificat valide sans donnée sensible', function () {
    $student = userWithRole('student', ['email' => 'fatimata@example.bf', 'phone' => '+226 70 12 34 56']);
    completeCourse($student->id);
    $c = Certificate::query()->first();

    $response = $this->get(route('certificates.verify', $c->verification_code))->assertOk()
        ->assertInertia(fn ($page) => $page->component('Public/Certificats/Verify')->where('state', 'valid')
            ->where('certificate.holder_name', $student->name)->where('certificate.number', $c->number));

    $html = $response->getContent();
    expect($html)->not->toContain('fatimata@example.bf')
        ->and($html)->not->toContain('70 12 34 56')
        ->and($html)->not->toContain($c->ulid);

    // Saisie avec tirets et minuscules acceptée.
    $this->get(route('certificates.verify.form', ['code' => strtolower($c->formattedCode())]))
        ->assertRedirect(route('certificates.verify', $c->verification_code));
});

it('affiche « révoqué » et « introuvable »', function () {
    $student = userWithRole('student');
    completeCourse($student->id);
    $c = Certificate::query()->first();
    $c->forceFill(['status' => 'revoked', 'revoked_at' => now(), 'revocation_reason' => 'Fraude constatée à l’examen'])->save();

    $this->get(route('certificates.verify', $c->verification_code))->assertOk()
        ->assertInertia(fn ($page) => $page->where('state', 'revoked'))
        ->assertDontSee('Fraude constatée');

    $this->get(route('certificates.verify', 'ZZZZZZZZZZ'))->assertNotFound()
        ->assertInertia(fn ($page) => $page->where('state', 'not_found')->where('certificate', null));
    // Le numéro séquentiel seul ne permet pas la vérification (pas d'énumération).
    $this->get(route('certificates.verify', $c->number))->assertNotFound();
});

it('limite le débit de la vérification publique', function () {
    RateLimiter::clear('certificate-verify');
    for ($i = 0; $i < CertificatsServiceProvider::VERIFY_PER_MINUTE; $i++) {
        $this->get(route('certificates.verify', 'ZZZZZZZZZZ'))->assertNotFound();
    }
    $this->get(route('certificates.verify', 'ZZZZZZZZZZ'))->assertStatus(429);
});

it('exige la confirmation du mot de passe pour révoquer', function () {
    $student = userWithRole('student');
    completeCourse($student->id);
    $c = Certificate::query()->first();
    $admin = userWithRole('super-admin');

    $this->actingAs($admin)->get(route('admin.certificates.revoke.create', $c))->assertRedirect(route('password.confirm'));
    $this->actingAs($admin)->post(route('admin.certificates.revoke', $c), ['reason' => 'Erreur de titulaire'])->assertRedirect(route('password.confirm'));
    expect($c->fresh()->isValid())->toBeTrue();

    $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('admin.certificates.revoke', $c), ['reason' => 'Erreur de titulaire'])
        ->assertRedirect(route('admin.certificates.index'));
    expect($c->fresh()->isValid())->toBeFalse()
        ->and($c->fresh()->revocation_reason)->toBe('Erreur de titulaire');

    // Un certificat révoqué n'est plus téléchargeable par son titulaire.
    $this->actingAs($student)->get(route('apprenant.certificates.download', $c))->assertForbidden();
});

it('réserve l’administration au personnel et permet la délivrance manuelle', function () {
    $student = userWithRole('student');
    $this->actingAs($student)->get(route('admin.certificates.index'))->assertForbidden();

    $admin = userWithRole('super-admin');
    $this->actingAs($admin)->get(route('admin.certificates.index'))->assertOk();
    $this->actingAs($admin)->post(route('admin.certificates.store'), [
        'email' => $student->email, 'title' => 'Excellence de l’accueil (présentiel)', 'kind' => 'attendance', 'hours' => 14,
    ])->assertRedirect();

    $c = Certificate::query()->first();
    expect($c->subject_type)->toBe('manual')->and($c->kind->value)->toBe('attendance');
    $this->actingAs($admin)->post(route('admin.certificates.regenerate', $c))->assertRedirect();
    $this->actingAs($student)->get(route('apprenant.certificates'))->assertOk()
        ->assertInertia(fn ($page) => $page->component('Apprenant/Certificats')->has('certificates', 1)
            ->where('certificates.0.linkedin_url', fn ($url) => str_starts_with($url, 'https://www.linkedin.com/profile/add?startTask=CERTIFICATION_NAME')));
});

it('délivre le certificat de cohorte à 80 % de présence et rien à 79 %', function () {
    // Cohorte de 5 séances d'une heure : 4 présences = 80 %.
    $small = cohortFixture(['final_validation' => 'none'], null, []);
    foreach (range(1, 5) as $n) {
        CohortSession::query()->create([
            'cohort_id' => $small->id, 'number' => $n, 'status' => SessionStatus::Completed,
            'starts_at' => now()->subDays(10 - $n)->setTime(19, 0), 'ends_at' => now()->subDays(10 - $n)->setTime(20, 0),
        ]);
    }
    $ok = userWithRole('student');
    app(EnrollmentService::class)->enroll($small, $ok, EnrollmentSource::Site);
    foreach (CohortSession::query()->where('cohort_id', $small->id)->orderBy('number')->take(4)->get() as $s) {
        CohortAttendance::query()->create(['cohort_session_id' => $s->id, 'user_id' => $ok->id, 'present' => true, 'manual' => true]);
    }

    // Cohorte standard de 24 séances : 19 présences = 79,2 %.
    $big = cohortFixture(['final_validation' => 'none']);
    $ko = userWithRole('student');
    app(EnrollmentService::class)->enroll($big, $ko, EnrollmentSource::Site);
    foreach ($big->sessions()->take(19)->get() as $s) {
        CohortAttendance::query()->create(['cohort_session_id' => $s->id, 'user_id' => $ko->id, 'present' => true, 'manual' => true]);
    }

    $this->artisan('programmes:evaluate-certificates', ['cohort' => $small->ulid])->assertSuccessful();
    $this->artisan('programmes:evaluate-certificates', ['cohort' => $big->ulid])->assertSuccessful();
    // Nouvelle évaluation par le bouton d'administration : toujours un seul certificat.
    $this->actingAs(userWithRole('super-admin'))->post(route('admin.certificates.evaluate-cohort', $small->ulid))->assertRedirect();

    $certs = Certificate::query()->get();
    expect($certs)->toHaveCount(1)
        ->and($certs[0]->user_id)->toBe($ok->id)
        ->and($certs[0]->subject_type)->toBe('cohort')
        ->and($certs[0]->subject_ulid)->toBe($small->ulid)
        ->and($certs[0]->hours)->toBe(5.0)
        ->and($certs[0]->title)->toStartWith('Certificat « ');
});

it('renvoie 404 et ne délivre rien quand le module est désactivé', function () {
    app(ModuleRegistry::class)->disable('certificats');
    $student = userWithRole('student');

    $this->get(route('certificates.verify.form'))->assertNotFound();
    $this->actingAs($student)->get(route('apprenant.certificates'))->assertNotFound();
    completeCourse($student->id);
    expect(Certificate::query()->count())->toBe(0);
});

it('produit l’aperçu PDF d’un modèle', function () {
    $this->seed(CertificatsDemoSeeder::class);
    $template = CertificateTemplate::query()->first();

    $response = $this->actingAs(userWithRole('super-admin'))->get(route('admin.certificates.templates.preview', $template))->assertOk();
    expect(substr($response->getContent(), 0, 4))->toBe('%PDF');
});
