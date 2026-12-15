<?php

use App\Modules\Cours\Enums\LessonType;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/helpers.php';

it('réordonne les modules et déplace une leçon d’un module à l’autre', function () {
    $course = courseFixture();
    [$first, $second] = $course->chapters()->get()->all();
    $moved = lessonOf($course, LessonType::Text);
    $ids = fn ($chapter) => $chapter->lessons()->get()->pluck('ulid')->all();
    $order = [
        ['ulid' => $second->ulid, 'lessons' => [$moved->ulid, ...$ids($second)]],
        ['ulid' => $first->ulid, 'lessons' => array_values(array_diff($ids($first), [$moved->ulid]))],
    ];

    $this->actingAs(userWithRole('super-admin'))
        ->put(route('formateur.courses.curriculum.reorder', $course), ['chapters' => $order])
        ->assertRedirect();

    expect($moved->fresh()->chapter_id)->toBe($second->id)
        ->and($second->fresh()->position)->toBe(1)
        ->and($first->fresh()->position)->toBe(2);
});

it('refuse un ordre incomplet ou venant d’un formateur étranger au cours', function () {
    $course = courseFixture();
    $chapters = $course->chapters()->get();
    $payload = ['chapters' => [['ulid' => $chapters[0]->ulid, 'lessons' => []]]];

    $this->actingAs(userWithRole('super-admin'))->put(route('formateur.courses.curriculum.reorder', $course), $payload)->assertStatus(422);
    $this->actingAs(userWithRole('instructor'))->put(route('formateur.courses.curriculum.reorder', $course), $payload)->assertForbidden();
});

it('crée un cours à partir de son seul titre', function () {
    $this->actingAs(userWithRole('super-admin'))
        ->post(route('formateur.courses.store'), ['title' => 'Gestion d’une mutuelle', 'level' => 'beginner', 'language' => 'fr', 'price' => 0, 'recognition' => 'certificate'])
        ->assertSessionHasNoErrors()->assertRedirect();

    $this->assertDatabaseHas('courses', ['title' => 'Gestion d’une mutuelle', 'status' => 'draft']);
});

it('donne une adresse libre quand le titre existe déjà et explique un titre absent', function () {
    $admin = userWithRole('super-admin');
    $data = ['title' => 'Même titre', 'level' => 'beginner', 'language' => 'fr', 'price' => 0, 'recognition' => 'certificate'];
    $this->actingAs($admin)->post(route('formateur.courses.store'), $data)->assertSessionHasNoErrors();
    $this->actingAs($admin)->post(route('formateur.courses.store'), $data)->assertSessionHasNoErrors();
    $this->assertDatabaseHas('courses', ['slug' => 'meme-titre-2']);

    $this->actingAs($admin)->post(route('formateur.courses.store'), [...$data, 'title' => ''])
        ->assertSessionHasErrors(['title' => 'Donnez un titre au cours.']);
});

it('ajoute texte et fichiers à une leçon, la duplique et retire un fichier', function () {
    Storage::fake('local');
    $course = courseFixture();
    $lesson = lessonOf($course, LessonType::Text);
    $trainer = userWithRole('super-admin');
    $body = ['title' => 'Leçon complète', 'content' => '<p>Texte</p><script>alert(1)</script>'];

    $this->actingAs($trainer)->post(route('formateur.courses.lessons.update', $lesson), [
        ...$body, '_method' => 'put', 'attachments' => [UploadedFile::fake()->create('guide.pdf', 20, 'application/pdf')],
    ])->assertSessionHasNoErrors();
    $lesson->refresh();
    expect($lesson->attachments)->toHaveCount(1)->and($lesson->content)->not->toContain('script');

    $this->actingAs($trainer)->post(route('formateur.courses.lessons.duplicate', $lesson))->assertSessionHasNoErrors();
    $copy = $course->lessons()->where('title', 'Leçon complète (copie)')->firstOrFail();
    expect($copy->position)->toBe($lesson->position + 1)->and($copy->attachments[0]['path'])->not->toBe($lesson->attachments[0]['path']);

    $this->actingAs($trainer)->put(route('formateur.courses.lessons.update', $lesson), [...$body, 'remove_attachments' => [0]])->assertSessionHasNoErrors();
    expect($lesson->fresh()->attachments)->toBeNull();
    Storage::disk('local')->assertExists($copy->attachments[0]['path']);
});

it('bloque les leçons suivantes d’un cours à suivre dans l’ordre, et une leçon pas encore ouverte', function () {
    $course = courseFixture(['is_sequential' => true, 'price' => 0]);
    $student = userWithRole('student');
    $this->actingAs($student)->post(route('cours.start', $course));
    $ordered = $course->chapters()->with('lessons')->get()->flatMap(fn ($c) => $c->lessons)->values();
    $ordered->each->update(['is_preview' => false, 'is_required' => true, 'drip_days' => null]);

    $this->actingAs($student)->get(route('apprenant.courses.learn', [$course, $ordered[0]]))->assertOk();
    $this->actingAs($student)->get(route('apprenant.courses.learn', [$course, $ordered[1]]))->assertForbidden();

    $course->update(['is_sequential' => false]);
    $this->actingAs($student)->get(route('apprenant.courses.learn', [$course, $ordered[1]]))->assertOk();
    $ordered[1]->update(['available_on' => now()->addWeek()]);
    $this->actingAs($student)->get(route('apprenant.courses.learn', [$course, $ordered[1]]))->assertForbidden();
});

it('réserve l’envoi d’images aux formateurs du cours', function () {
    Storage::fake('public');
    $course = courseFixture();
    $send = fn ($user) => $this->actingAs($user)->postJson(route('formateur.courses.images', $course), ['file' => UploadedFile::fake()->image('a.jpg')]);
    $send(userWithRole('instructor'))->assertForbidden();
    $send(userWithRole('super-admin'))->assertOk()->assertJsonStructure(['url']);
});

it('transforme une lecture en vidéo, mais jamais un quiz', function () {
    $course = courseFixture();
    $admin = userWithRole('super-admin');
    $text = lessonOf($course, LessonType::Text);
    $video = ['type' => 'video', 'title' => 'Devient une vidéo', 'video_source' => 'youtube'];

    $this->actingAs($admin)->put(route('formateur.courses.lessons.update', $text), $video)->assertSessionHasErrors('video_url');
    $this->actingAs($admin)->put(route('formateur.courses.lessons.update', $text), [...$video, 'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'])->assertSessionHasNoErrors();
    expect($text->fresh()->type)->toBe(LessonType::Video);

    $quiz = lessonOf($course, LessonType::Quiz);
    $this->actingAs($admin)->put(route('formateur.courses.lessons.update', $quiz), ['type' => 'text', 'title' => 'Toujours un quiz'])->assertSessionHasNoErrors();
    expect($quiz->fresh()->type)->toBe(LessonType::Quiz);
});
