<?php

use App\Core\Modules\ModuleRegistry;
use App\Modules\LiveClass\Models\LiveEvent;
use App\Modules\LiveClass\Models\LiveMeeting;
use App\Modules\LiveClass\Models\LiveParticipant;
use App\Modules\LiveClass\Services\AttendanceProcessor;
use App\Modules\LiveClass\Services\LiveSettings;
use App\Modules\LiveClass\Services\MeetingService;
use App\Modules\LiveClass\Services\RecordingSync;
use App\Modules\Programmes\Enums\EnrollmentSource;
use App\Modules\Programmes\Models\CohortAttendance;
use App\Modules\Programmes\Models\CohortSession;
use App\Modules\Programmes\Services\EnrollmentService;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;

require_once __DIR__.'/../Programmes/helpers.php';

const WH_SECRET = 'jeton-secret-de-test';

function liveSettings(array $values = []): LiveSettings
{
    $s = app(LiveSettings::class);
    foreach ($values as $k => $v) {
        $s->set($k, $v);
    }

    return $s;
}

function signedZoom(array $payload, ?string $secret = WH_SECRET): array
{
    $body = json_encode($payload);
    $ts = (string) time();

    return [$body, ['x-zm-request-timestamp' => $ts, 'x-zm-signature' => 'v0='.hash_hmac('sha256', "v0:{$ts}:{$body}", (string) $secret), 'Content-Type' => 'application/json']];
}

function postZoom(array $payload, ?string $secret = WH_SECRET)
{
    [$body, $headers] = signedZoom($payload, $secret);
    $server = collect($headers)->mapWithKeys(fn ($v, $k) => ['HTTP_'.strtoupper(str_replace('-', '_', $k)) => $v])->all();

    return test()->call('POST', '/webhooks/zoom', [], [], [], $server + ['CONTENT_TYPE' => 'application/json'], $body);
}

/** Cohorte avec une séance dans le futur, un inscrit actif et une réunion rattachée. */
function liveFixture(): array
{
    $cohort = cohortFixture();
    $session = CohortSession::query()->where('cohort_id', $cohort->id)->orderBy('starts_at')->first();
    $session->forceFill(['starts_at' => now()->addDay()->setTime(19, 0), 'ends_at' => now()->addDay()->setTime(20, 0)])->save();
    $student = userWithRole('student', ['email' => 'awa@example.test', 'name' => 'Awa Ouedraogo']);
    app(EnrollmentService::class)->enroll($cohort, $student, EnrollmentSource::Admin);
    $meeting = LiveMeeting::query()->create(['cohort_session_id' => $session->id, 'provider' => 'simulated', 'meeting_id' => '123456']);

    return [$cohort, $session->fresh(), $student, $meeting];
}

it('refuse un webhook à signature invalide', function () {
    liveSettings(['zoom_webhook_secret' => WH_SECRET]);
    postZoom(['event' => 'meeting.ended', 'payload' => ['object' => ['id' => '123456']]], 'mauvais-secret')->assertUnauthorized();
    expect(LiveEvent::query()->count())->toBe(0);
});

it('refuse un webhook quand aucun jeton secret n’est configuré', function () {
    postZoom(['event' => 'meeting.ended', 'payload' => ['object' => ['id' => '1']]], '')->assertUnauthorized();
});

it('répond à la validation d’URL de Zoom', function () {
    liveSettings(['zoom_webhook_secret' => WH_SECRET]);
    $res = postZoom(['event' => 'endpoint.url_validation', 'payload' => ['plainToken' => 'abc123']]);
    $res->assertOk()->assertJson(['plainToken' => 'abc123', 'encryptedToken' => hash_hmac('sha256', 'abc123', WH_SECRET)]);
});

it('traite un même événement une seule fois (idempotence)', function () {
    liveSettings(['zoom_webhook_secret' => WH_SECRET]);
    [, , , $meeting] = liveFixture();
    $payload = ['event' => 'meeting.participant_left', 'event_ts' => 1, 'payload' => ['object' => ['id' => '123456', 'participant' => [
        'user_name' => 'Awa', 'email' => 'awa@example.test', 'join_time' => '2027-01-11T19:00:00Z', 'leave_time' => '2027-01-11T19:30:00Z',
    ]]]];
    postZoom($payload)->assertOk();
    postZoom($payload)->assertOk()->assertJson(['status' => 'duplicate']);

    expect(LiveEvent::query()->count())->toBe(1)
        ->and(LiveParticipant::query()->where('cohort_session_id', $meeting->cohort_session_id)->first()->minutes)->toBe(30);
});

it('calcule la présence avec un seuil de 70 % : limite incluse', function () {
    [, $session, $student] = liveFixture(); // séance d'une heure : 42 min = 70 %
    $processor = app(AttendanceProcessor::class);

    $processor->process($session, [['name' => 'Awa', 'email' => 'AWA@example.test', 'minutes' => 41]]);
    $a = CohortAttendance::query()->where('user_id', $student->id)->first();
    expect($a->present)->toBeFalse()->and($a->minutes)->toBe(41);

    $processor->process($session, [['name' => 'Awa', 'email' => 'awa@example.test', 'minutes' => 20], ['name' => 'Awa', 'email' => 'awa@example.test', 'minutes' => 22]]);
    $a = CohortAttendance::query()->where('user_id', $student->id)->first();
    expect($a->present)->toBeTrue()->and($a->minutes)->toBe(42)->and($a->manual)->toBeFalse();
});

it('n’écrase pas une présence saisie à la main', function () {
    [, $session, $student] = liveFixture();
    CohortAttendance::query()->create(['cohort_session_id' => $session->id, 'user_id' => $student->id, 'present' => true, 'minutes' => 5, 'manual' => true]);

    app(AttendanceProcessor::class)->process($session, [['name' => 'Awa', 'email' => 'awa@example.test', 'minutes' => 0 + 2]]);

    $a = CohortAttendance::query()->where('user_id', $student->id)->first();
    expect($a->present)->toBeTrue()->and($a->minutes)->toBe(5)->and($a->manual)->toBeTrue();
});

it('met un participant inconnu dans la file puis le rapproche à la main', function () {
    [, $session, $student] = liveFixture();
    $processor = app(AttendanceProcessor::class);
    $processor->process($session, [['name' => 'Inconnu Total', 'email' => 'x@elsewhere.test', 'minutes' => 55]]);

    $p = LiveParticipant::query()->first();
    expect($p->status)->toBe('pending')->and(CohortAttendance::query()->count())->toBe(0);

    $processor->resolve($p, $student->id);
    expect($p->fresh()->status)->toBe('matched')
        ->and(CohortAttendance::query()->where('user_id', $student->id)->first()->present)->toBeTrue();
});

it('rapproche par nom unique quand l’adresse e-mail est absente', function () {
    [, $session, $student] = liveFixture();
    app(AttendanceProcessor::class)->process($session, [['name' => 'awa ouedraogo', 'email' => null, 'minutes' => 50]]);

    expect(CohortAttendance::query()->where('user_id', $student->id)->exists())->toBeTrue();
});

it('crée les réunions Zoom : jeton demandé et lien enregistré', function () {
    Http::fake([
        'zoom.us/oauth/token*' => Http::response(['access_token' => 'tok-1'], 200),
        'api.zoom.us/v2/users/me/meetings' => Http::sequence()
            ->push(['id' => 987001, 'join_url' => 'https://zoom.us/j/987001?pwd=x', 'password' => 'pw1'], 201)
            ->push(['id' => 987002, 'join_url' => 'https://zoom.us/j/987002?pwd=y', 'password' => 'pw2'], 201),
    ]);
    liveSettings(['driver' => 'zoom', 'zoom_account_id' => 'acc', 'zoom_client_id' => 'cid', 'zoom_client_secret' => 'sec']);
    $cohort = cohortFixture();
    CohortSession::query()->where('cohort_id', $cohort->id)->update(['starts_at' => now()->addDays(2), 'ends_at' => now()->addDays(2)->addHour()]);
    $cohort->sessions()->where('number', '>', 2)->delete();

    $r = app(MeetingService::class)->createForCohort($cohort);

    expect($r['created'])->toBe(2)->and($r['provider'])->toBe('zoom');
    $session = $cohort->sessions()->orderBy('number')->first();
    expect($session->meeting_url)->toStartWith('https://zoom.us/j/9870')
        ->and(LiveMeeting::query()->where('provider', 'zoom')->count())->toBe(2);
    Http::assertSent(fn ($req) => str_contains($req->url(), 'oauth/token') && $req['grant_type'] === 'account_credentials' && $req['account_id'] === 'acc');
    Http::assertSent(fn ($req) => str_contains($req->url(), '/users/me/meetings') && $req['settings']['waiting_room'] === true && $req->hasHeader('Authorization', 'Bearer tok-1'));
});

it('retombe sur le simulateur tant que Zoom n’est pas configuré', function () {
    Http::fake();
    liveSettings(['driver' => 'zoom']);
    [$cohort] = liveFixture();

    $r = app(MeetingService::class)->createForCohort($cohort);

    expect($r['provider'])->toBe('simulated')->and($r['created'])->toBeGreaterThan(0);
    Http::assertNothingSent();
});

it('synchronise l’enregistrement par Zoom et ne remplace pas un lien saisi à la main', function () {
    Http::fake([
        'zoom.us/oauth/token*' => Http::response(['access_token' => 'tok'], 200),
        'api.zoom.us/v2/meetings/123456/recordings' => Http::response(['share_url' => 'https://zoom.us/rec/share/abc', 'duration' => 60], 200),
    ]);
    liveSettings(['driver' => 'zoom', 'zoom_account_id' => 'acc', 'zoom_client_id' => 'cid', 'zoom_client_secret' => 'sec']);
    [, $session, , $meeting] = liveFixture();
    $meeting->update(['provider' => 'zoom']);
    $session->forceFill(['starts_at' => now()->subHours(3), 'ends_at' => now()->subHours(2)])->save();

    expect(app(RecordingSync::class)->syncPending())->toBe(1)
        ->and($session->fresh()->recording_url)->toBe('https://zoom.us/rec/share/abc');

    $session->forceFill(['recording_url' => 'https://exemple.test/manuel'])->save();
    $meeting->fresh()->session->refresh();
    expect(app(RecordingSync::class)->apply($meeting->fresh()->load('session'), 'https://zoom.us/rec/share/zzz'))->toBeFalse();
});

it('rattache l’enregistrement à la réception de recording.completed', function () {
    liveSettings(['zoom_webhook_secret' => WH_SECRET]);
    [, $session] = liveFixture();

    postZoom(['event' => 'recording.completed', 'payload' => ['object' => ['id' => '123456', 'share_url' => 'https://zoom.us/rec/share/xyz']]])->assertOk();

    expect($session->fresh()->recording_url)->toBe('https://zoom.us/rec/share/xyz');
});

it('calcule la présence à la fin de la réunion', function () {
    liveSettings(['zoom_webhook_secret' => WH_SECRET]);
    [, $session, $student, $meeting] = liveFixture();
    $meeting->update(['meeting_id' => '555']);

    postZoom(['event' => 'meeting.ended', 'payload' => ['object' => ['id' => '555']]])->assertOk();

    // pilote simulé : « apprenant@prime.test » n'est pas inscrit → file ; l'inscrit n'a pas de présence
    expect(LiveParticipant::query()->where('status', 'pending')->count())->toBe(2)
        ->and($meeting->fresh()->attendance_processed_at)->not->toBeNull()
        ->and(LiveEvent::query()->first()->status)->toBe('processed');
});

it('ne renvoie jamais les secrets à l’interface et refuse l’accès à un apprenant', function () {
    liveSettings(['zoom_client_secret' => 'super-secret-9999', 'zoom_webhook_secret' => 'wh-secret-4321']);
    $admin = userWithRole('super-admin');

    $res = $this->actingAs($admin)->get(route('admin.live.index', ['onglet' => 'configuration']))->assertOk();
    $json = json_encode($res->viewData('page')['props']);
    expect($json)->not->toContain('super-secret-9999')->not->toContain('wh-secret-4321')
        ->and($res->viewData('page')['props']['settings']['zoom_client_secret_mask'])->toBe('••••9999');

    $this->actingAs(userWithRole('student'))->get(route('admin.live.index'))->assertForbidden();
    $this->actingAs(userWithRole('student'))->put(route('admin.live.settings'), ['driver' => 'simulated', 'presence_threshold' => 70, 'auto_create' => false])->assertForbidden();
});

it('conserve un secret laissé vide à l’enregistrement', function () {
    liveSettings(['zoom_client_secret' => 'ancien-secret']);
    $this->actingAs(userWithRole('super-admin'))->put(route('admin.live.settings'), [
        'driver' => 'zoom', 'zoom_account_id' => 'a', 'zoom_client_id' => 'b', 'zoom_client_secret' => '', 'presence_threshold' => 80, 'auto_create' => true,
    ])->assertRedirect();

    $s = app(LiveSettings::class);
    expect($s->get('zoom_client_secret'))->toBe('ancien-secret')->and($s->thresholdPercent())->toBe(80)->and($s->autoCreate())->toBeTrue();
});

it('autorise un membre du personnel doté de la permission', function () {
    $staff = userWithRole('staff');
    $staff->givePermissionTo(Permission::findOrCreate('live.session.manage', 'web'));

    $this->actingAs($staff)->get(route('admin.live.index'))->assertOk();
});

it('teste la connexion Zoom avec Http::fake', function () {
    Http::fake(['zoom.us/oauth/token*' => Http::response(['access_token' => 't'], 200)]);
    liveSettings(['driver' => 'zoom', 'zoom_account_id' => 'a', 'zoom_client_id' => 'b', 'zoom_client_secret' => 'c']);

    $this->actingAs(userWithRole('super-admin'))->post(route('admin.live.test'))->assertSessionHas('success');
});

it('répond 404 quand le module est désactivé', function () {
    app(ModuleRegistry::class)->disable('liveclass');

    $this->actingAs(userWithRole('super-admin'))->get('/admin/live')->assertNotFound();
});
