<?php

use App\Modules\Cours\Enums\LessonType;
use App\Modules\Cours\Models\QuizAttempt;

require_once __DIR__.'/helpers.php';

it('enregistre les réglages d’affichage et les transmet au lecteur', function () {
    $course = courseFixture();
    $lesson = lessonOf($course, LessonType::Quiz);
    $quiz = $lesson->quiz()->firstOrFail();

    $this->actingAs(userWithRole('super-admin'))->put(route('formateur.courses.quiz.settings', $quiz->ulid), [
        'pass_percent' => 80, 'question_order' => 'descending', 'layout' => 'full', 'hide_previous' => true,
        'hide_question_number' => true, 'shuffle_answers' => false, 'show_answers' => 'never',
    ])->assertSessionHasNoErrors();

    expect($quiz->refresh())->pass_percent->toBe(80)->layout->toBe('full')->hide_previous->toBeTrue()->hide_question_number->toBeTrue();

    $student = courseStudent($course);
    $this->actingAs($student)->post(route('apprenant.courses.quiz.start', [$course, $lesson]));
    // Ordre décroissant : la dernière question créée arrive en premier.
    expect(array_column(QuizAttempt::query()->firstOrFail()->questions, 'id'))->toBe($quiz->questions()->pluck('course_questions.id')->sortDesc()->values()->all());
    $this->actingAs($student)->get(route('apprenant.courses.learn', [$course, $lesson]))
        ->assertInertia(fn ($page) => $page->where('lesson.quiz.layout', 'full')->where('lesson.quiz.hide_question_number', true));
});

it('tire le nombre demandé de questions', function () {
    $course = courseFixture();
    $lesson = lessonOf($course, LessonType::Quiz);
    $lesson->quiz()->firstOrFail()->update(['draw_count' => 1]);

    $this->actingAs(courseStudent($course))->post(route('apprenant.courses.quiz.start', [$course, $lesson]));

    expect(QuizAttempt::query()->firstOrFail()->questions)->toHaveCount(1);
});
