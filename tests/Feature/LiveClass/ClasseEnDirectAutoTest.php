<?php

use App\Modules\Cours\Enums\EnrollmentStatus;
use App\Modules\Cours\Models\CourseEnrollment;
use App\Modules\Cours\Models\CourseLesson;
use App\Modules\Cours\Models\LessonProgress;
use App\Modules\LiveClass\Models\LiveMeeting;
use App\Modules\LiveClass\Models\LiveParticipant;
use App\Modules\LiveClass\Services\AttendancePoller;
use App\Modules\LiveClass\Services\AttendanceProcessor;
use App\Modules\LiveClass\Services\LiveSettings;
use App\Modules\LiveClass\Services\Providers\GoogleMeetProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/../Cours/helpers.php';

function googleSettings(): void
{
    $s = app(LiveSettings::class);
    $s->set('driver', 'google_meet');
    $s->set('google_client_id', 'gid');
    $s->set('google_client_secret', 'gsecret');
    $s->set('google_refresh_token', 'grefresh');
    Cache::flush();
}

function fakeGoogle(array $participants = [], array $sessions = [], ?array $recording = null): void
{
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'tok-g'], 200),
        'www.googleapis.com/calendar/v3/calendars/primary/events*' => Http::response([
            'id' => 'evt1', 'hangoutLink' => 'https://meet.google.com/abc-defg-hij', 'conferenceData' => ['conferenceId' => 'abc-defg-hij'],
        ], 200),
        'meet.googleapis.com/v2/conferenceRecords/rec1/recordings*' => Http::response($recording ?? ['recordings' => []], 200),
        'meet.googleapis.com/v2/conferenceRecords/rec1/participants/*/participantSessions*' => Http::response(['participantSessions' => $sessions], 200),
        'meet.googleapis.com/v2/conferenceRecords/rec1/participants*' => Http::response(['participants' => $participants], 200),
        'meet.googleapis.com/v2/conferenceRecords*' => Http::response(['conferenceRecords' => [['name' => 'conferenceRecords/rec1']]], 200),
    ]);
}

/** Séance suivie, terminée depuis 30 minutes, avec un apprenant inscrit « Awa Ouedraogo ». */
/** La leçon est validée pour cet utilisateur (progression rattachée à son inscription au cours). */
function lessonDone(CourseLesson $lesson, $user): bool
{
    return LessonProgress::query()->where('lesson_id', $lesson->id)->whereNotNull('completed_at')
        ->whereIn('enrollment_id', CourseEnrollment::query()->where('user_id', $user->id)->select('id'))->exists();
}

function trackedLesson(string $provider = 'google_meet'): array
{
    $course = courseFixture();
    $lesson = CourseLesson::query()->create([
        'course_id' => $course->id, 'chapter_id' => $course->chapters()->firstOrFail()->id, 'type' => 'live', 'title' => 'Séance suivie',
        'position' => 9, 'external_url' => 'https://meet.google.com/abc-defg-hij', 'live_starts_at' => now()->subMinutes(90), 'duration_minutes' => 60,
    ]);
    $student = courseStudent($course);
    $student->forceFill(['name' => 'Awa Ouedraogo', 'email' => 'awa@example.test'])->save();
    $meeting = LiveMeeting::query()->create(['course_lesson_id' => $lesson->id, 'provider' => $provider, 'meeting_id' => 'evt1|abc-defg-hij']);

    return [$course, $lesson, $student, $meeting];
}

it('crée la réunion Google Meet via Google Agenda et enregistre le lien', function () {
    googleSettings();
    fakeGoogle();
    $meeting = app(GoogleMeetProvider::class)->createMeeting('Séance', now()->addDay(), 60);

    expect($meeting['id'])->toBe('evt1|abc-defg-hij')->and($meeting['join_url'])->toBe('https://meet.google.com/abc-defg-hij');
    Http::assertSent(fn ($r) => str_contains($r->url(), 'conferenceDataVersion=1') && $r->hasHeader('Authorization', 'Bearer tok-g'));
});

it('relève les participants Google Meet : minutes cumulées sur plusieurs connexions', function () {
    googleSettings();
    fakeGoogle(
        [['name' => 'conferenceRecords/rec1/participants/p1', 'signedinUser' => ['displayName' => 'Awa Ouedraogo']]],
        [['startTime' => '2027-01-12T19:00:00Z', 'endTime' => '2027-01-12T19:20:00Z'], ['startTime' => '2027-01-12T19:30:00Z', 'endTime' => '2027-01-12T19:55:00Z']],
    );
    $rows = app(GoogleMeetProvider::class)->participants('evt1|abc-defg-hij');

    expect($rows)->toHaveCount(1)->and($rows[0]['name'])->toBe('Awa Ouedraogo')->and($rows[0]['minutes'])->toBe(45)->and($rows[0]['email'])->toBeNull();
});

it('crée la réunion automatiquement à l’enregistrement de la leçon (sans lien collé)', function () {
    $course = courseFixture();
    $chapter = $course->chapters()->firstOrFail();
    $admin = userWithRole('super-admin');

    // pilote par défaut = simulateur : réunion fictive, lien posé par le serveur
    $this->actingAs($admin)->post(route('formateur.courses.lessons.store', $chapter), [
        'type' => 'live', 'title' => 'Séance auto', 'auto_meeting' => 1, 'live_starts_at' => '2027-01-12T19:00', 'duration_minutes' => 60,
    ])->assertSessionHasNoErrors();

    $lesson = CourseLesson::query()->where('title', 'Séance auto')->firstOrFail();
    $meeting = LiveMeeting::query()->where('course_lesson_id', $lesson->id)->first();
    expect($meeting)->not->toBeNull()->and($lesson->external_url)->toStartWith('https://');

    // décocher la case annule la réunion, le formateur colle son propre lien
    $this->actingAs($admin)->put(route('formateur.courses.lessons.update', $lesson), [
        'type' => 'live', 'title' => 'Séance auto', 'auto_meeting' => 0, 'external_url' => 'https://zoom.us/j/555', 'live_starts_at' => '2027-01-12T19:00', 'duration_minutes' => 60,
    ])->assertSessionHasNoErrors();
    expect(LiveMeeting::query()->where('course_lesson_id', $lesson->id)->exists())->toBeFalse()
        ->and($lesson->fresh()->external_url)->toBe('https://zoom.us/j/555');
});

it('valide la leçon des présents (seuil 70 %) et met les inconnus en attente', function () {
    [, $lesson, $student] = trackedLesson();
    $processor = app(AttendanceProcessor::class);

    $processor->processLesson($lesson, [['name' => 'Awa Ouedraogo', 'email' => null, 'minutes' => 41]]);
    expect(LessonProgress::query()->where('lesson_id', $lesson->id)->count())->toBe(0);

    $processor->processLesson($lesson, [['name' => 'Awa Ouedraogo', 'email' => null, 'minutes' => 25], ['name' => 'Awa Ouedraogo', 'email' => null, 'minutes' => 20]]);
    expect(lessonDone($lesson, $student))->toBeTrue();

    $stats = $processor->processLesson($lesson, [['name' => 'Papa Inconnu', 'email' => null, 'minutes' => 55]]);
    expect($stats['pending'])->toBe(1);
    $p = LiveParticipant::query()->where('course_lesson_id', $lesson->id)->where('status', 'pending')->firstOrFail();

    $other = courseStudent($lesson->course);
    $processor->resolve($p, $other->id);
    expect(lessonDone($lesson, $other))->toBeTrue();
});

it('ne valide pas les inscrits suspendus', function () {
    [, $lesson, $student] = trackedLesson();
    $lesson->course->enrollments()->where('user_id', $student->id)->update(['status' => EnrollmentStatus::Cancelled->value]);

    app(AttendanceProcessor::class)->processLesson($lesson, [['name' => 'Awa Ouedraogo', 'email' => null, 'minutes' => 60]]);

    expect(LessonProgress::query()->where('lesson_id', $lesson->id)->count())->toBe(0);
});

it('relève automatiquement la présence des réunions Google Meet terminées', function () {
    googleSettings();
    [, $lesson, $student, $meeting] = trackedLesson();
    fakeGoogle(
        [['name' => 'conferenceRecords/rec1/participants/p1', 'signedinUser' => ['displayName' => 'Awa Ouedraogo']]],
        [['startTime' => '2027-01-12T19:00:00Z', 'endTime' => '2027-01-12T19:55:00Z']],
    );

    expect(app(AttendancePoller::class)->run())->toBe(1);
    expect($meeting->fresh()->attendance_processed_at)->not->toBeNull()
        ->and(lessonDone($lesson, $student))->toBeTrue();

    expect(app(AttendancePoller::class)->run())->toBe(0); // déjà relevée
});

it('ne relève pas une réunion encore en cours ni le simulateur', function () {
    googleSettings();
    [, $lesson, , $meeting] = trackedLesson();
    $lesson->forceFill(['live_starts_at' => now()->subMinutes(20)])->save(); // finie depuis 0 min : trop tôt
    fakeGoogle();
    expect(app(AttendancePoller::class)->run())->toBe(0);

    $lesson->forceFill(['live_starts_at' => now()->subMinutes(120)])->save();
    $meeting->forceFill(['provider' => 'simulated'])->save();
    expect(app(AttendancePoller::class)->run())->toBe(0);
});

it('ne valide plus la leçon au clic sur Rejoindre quand la présence est relevée automatiquement', function () {
    [$course, $lesson, $student] = trackedLesson();
    $lesson->forceFill(['live_starts_at' => now()->subMinutes(5)])->save();

    $this->actingAs($student)->get(route('apprenant.courses.lessons.join', [$course, $lesson]))->assertRedirect('https://meet.google.com/abc-defg-hij');
    expect(LessonProgress::query()->where('lesson_id', $lesson->id)->count())->toBe(0);

    $this->actingAs($student)->get(route('apprenant.courses.learn', [$course, $lesson]))
        ->assertInertia(fn (Assert $p) => $p->where('lesson.live.tracked', true)->where('lesson.live.threshold', 70));
});

it('permet au formateur de rapprocher un participant non reconnu', function () {
    [$course, $lesson] = trackedLesson();
    $instructor = userWithRole('instructor');
    $course->instructors()->attach($instructor->id);
    app(AttendanceProcessor::class)->processLesson($lesson, [['name' => 'Papa Inconnu', 'email' => null, 'minutes' => 58]]);
    $p = LiveParticipant::query()->where('course_lesson_id', $lesson->id)->firstOrFail();
    $other = courseStudent($course);

    $this->actingAs($instructor)->put(route('formateur.live.resolve', $p), ['user' => $other->ulid])->assertSessionHasNoErrors();

    expect($p->fresh()->status)->toBe('matched')
        ->and(lessonDone($lesson, $other))->toBeTrue();
});
