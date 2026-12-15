<?php

use App\Modules\Cours\Enums\LessonType;
use App\Modules\Cours\Models\CourseLesson;
use App\Modules\Cours\Models\LessonProgress;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/helpers.php';

/** Classe en direct dans le premier chapitre du cours, commençant dans $minutes minutes (négatif = déjà commencée). */
function liveLesson($course, int $minutes, array $extra = []): CourseLesson
{
    return CourseLesson::query()->create([
        'course_id' => $course->id, 'chapter_id' => $course->chapters()->firstOrFail()->id, 'type' => LessonType::Live, 'title' => 'Séance de questions',
        'position' => 9, 'external_url' => 'https://zoom.us/j/123456789', 'live_starts_at' => now()->addMinutes($minutes), 'duration_minutes' => 60, ...$extra,
    ]);
}

it('crée une classe en direct avec son lien, sa date et son replay', function () {
    $course = courseFixture();
    $chapter = $course->chapters()->firstOrFail();
    $admin = userWithRole('super-admin');

    $this->actingAs($admin)->post(route('formateur.courses.lessons.store', $chapter), ['type' => 'live', 'title' => 'Séance 1'])
        ->assertSessionHasErrors(['external_url', 'live_starts_at']);

    $this->actingAs($admin)->post(route('formateur.courses.lessons.store', $chapter), [
        'type' => 'live', 'title' => 'Séance 1', 'external_url' => 'https://meet.google.com/abc-defg-hij', 'live_starts_at' => '2027-01-12T19:00', 'duration_minutes' => 90,
        'video_url' => 'https://evil.example/replay',
    ])->assertSessionHasErrors('video_url');

    $this->actingAs($admin)->post(route('formateur.courses.lessons.store', $chapter), [
        'type' => 'live', 'title' => 'Séance 1', 'external_url' => 'https://meet.google.com/abc-defg-hij', 'live_starts_at' => '2027-01-12T19:00', 'duration_minutes' => 90,
        'video_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
    ])->assertSessionHasNoErrors();

    $lesson = CourseLesson::query()->where('title', 'Séance 1')->firstOrFail();
    expect($lesson->type)->toBe(LessonType::Live)->and($lesson->liveEndsAt()->format('H:i'))->toBe('20:30')->and($lesson->video_url)->toContain('youtube.com');
});

it('garde le lien caché avant la séance et refuse de rejoindre ou de terminer', function () {
    $course = courseFixture();
    $lesson = liveLesson($course, 180);
    $student = courseStudent($course);

    $this->actingAs($student)->get(route('apprenant.courses.learn', [$course, $lesson]))->assertOk()
        ->assertInertia(fn (Assert $p) => $p->where('lesson.external_url', null)->where('lesson.live.state', 'upcoming')->where('lesson.live.can_join', false));
    $this->actingAs($student)->get(route('apprenant.courses.lessons.join', [$course, $lesson]))->assertRedirect()->assertSessionHas('error');
    $this->actingAs($student)->post(route('apprenant.courses.lessons.complete', [$course, $lesson]))->assertSessionHas('error');

    expect(LessonProgress::query()->where('lesson_id', $lesson->id)->count())->toBe(0);
});

it('enregistre la présence quand on rejoint pendant la séance', function () {
    $course = courseFixture();
    $lesson = liveLesson($course, -5);
    $student = courseStudent($course);

    $this->actingAs($student)->get(route('apprenant.courses.learn', [$course, $lesson]))
        ->assertInertia(fn (Assert $p) => $p->where('lesson.live.state', 'open')->where('lesson.live.can_join', true)->where('lesson.external_url', null));

    $this->actingAs($student)->get(route('apprenant.courses.lessons.join', [$course, $lesson]))->assertRedirect('https://zoom.us/j/123456789');
    expect(LessonProgress::query()->where('lesson_id', $lesson->id)->count())->toBe(1);
});

it('refuse de rejoindre à un utilisateur non inscrit', function () {
    $course = courseFixture();
    $lesson = liveLesson($course, -5);

    $this->actingAs(userWithRole('student'))->get(route('apprenant.courses.lessons.join', [$course, $lesson]))->assertForbidden();
});

it('montre le replay après la séance et permet de la terminer', function () {
    $course = courseFixture();
    $lesson = liveLesson($course, -300, ['video_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ']);
    $student = courseStudent($course);

    $this->actingAs($student)->get(route('apprenant.courses.learn', [$course, $lesson]))
        ->assertInertia(fn (Assert $p) => $p->where('lesson.live.state', 'ended')->where('lesson.live.can_join', false)->where('lesson.live.replay_embed', fn ($v) => str_contains((string) $v, 'youtube')));
    $this->actingAs($student)->get(route('apprenant.courses.lessons.join', [$course, $lesson]))->assertRedirect()->assertSessionHas('error');

    $this->actingAs($student)->post(route('apprenant.courses.lessons.complete', [$course, $lesson]));
    expect(LessonProgress::query()->where('lesson_id', $lesson->id)->count())->toBe(1);
});

it('liste au formateur les classes en direct de ses cours', function () {
    $course = courseFixture();
    $trainer = userWithRole('instructor');
    $course->instructors()->attach($trainer->id);
    $lesson = liveLesson($course, 600);
    liveLesson(courseFixture(), 600, ['title' => 'Séance d’un autre cours']);

    $this->actingAs($trainer)->get(route('formateur.live.index'))->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('Formateur/Live/Index')->has('upcoming', 1)->where('upcoming.0.title', $lesson->title)->where('upcoming.0.kind', 'course'));
});
