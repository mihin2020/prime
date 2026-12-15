<?php

use App\Modules\Cours\Enums\LessonType;
use App\Modules\Cours\Models\CourseQuestion;
use App\Modules\Cours\Models\QuizAttempt;
use App\Modules\Cours\Services\QuizService;

require_once __DIR__.'/helpers.php';

/** Saisie du formateur, bonne réponse et mauvaise réponse pour chaque type ajouté. */
dataset('types', [
    'texte à trous' => ['fill_blank', ['text' => 'La [cotisation] finance la [mutuelle|caisse].'], fn ($q) => ['Cotisation', 'CAISSE'], fn ($q) => ['impôt', 'caisse']],
    'correspondance' => ['matching', ['pairs' => [['left' => 'CSU', 'right' => 'Couverture'], ['left' => 'AMU', 'right' => 'Assurance']]], fn ($q) => $q->correct, fn ($q) => array_combine(array_keys($q->correct), array_reverse(array_values($q->correct)))],
    'mise en ordre' => ['ordering', ['items' => ['Étude', 'Assemblée', 'Agrément']], fn ($q) => $q->correct, fn ($q) => array_reverse($q->correct)],
    'réponse en image' => ['image_answer', ['images' => [['url' => '/storage/a.png', 'answer' => 'Caisse|Guichet']]], fn ($q) => array_map(fn () => 'guichet', $q->correct), fn ($q) => array_map(fn () => 'bureau', $q->correct)],
    'épingle' => ['pin', ['image' => '/storage/a.png', 'zones' => [['x' => 10, 'y' => 10, 'w' => 20, 'h' => 20]]], fn ($q) => [[15, 25]], fn ($q) => [[80, 80]]],
    'marquage' => ['image_marking', ['image' => '/storage/a.png', 'zones' => [['x' => 0, 'y' => 0, 'w' => 10, 'h' => 10], ['x' => 50, 'y' => 50, 'w' => 10, 'h' => 10]]], fn ($q) => [[55, 55], [5, 5]], fn ($q) => [[5, 5], [6, 6]]],
    'curseur' => ['range', ['min' => 0, 'max' => 100, 'step' => 1, 'from' => 70, 'to' => 80], fn ($q) => 75, fn ($q) => 60],
    'graphique' => ['graph', ['min' => -5, 'max' => 5, 'points' => [[1, 2], [-3, 0]]], fn ($q) => [[-3, 0], [1, 2]], fn ($q) => [[1, 2]]],
    'puzzle' => ['puzzle', ['image' => '/storage/a.png', 'size' => 2], fn ($q) => [0, 1, 2, 3], fn ($q) => [1, 0, 2, 3]],
]);

it('crée, présente et corrige chaque type de question', function (string $type, array $details, Closure $right, Closure $wrong) {
    $course = courseFixture();
    $lesson = lessonOf($course, LessonType::Quiz);
    $quiz = $lesson->quiz()->firstOrFail();

    $this->actingAs(userWithRole('super-admin'))
        ->post(route('formateur.courses.questions.store', $course->ulid), ['type' => $type, 'prompt' => 'Question de type '.$type, 'points' => 2, 'details' => $details])
        ->assertSessionHasNoErrors();
    $question = CourseQuestion::query()->where('type', $type)->firstOrFail();

    $service = app(QuizService::class);
    expect($service->isCorrect($question, $right($question)))->toBeTrue()
        ->and($service->isCorrect($question, $wrong($question)))->toBeFalse()
        ->and($service->isCorrect($question, null))->toBeFalse();

    // Dans le lecteur, aucune solution n'est transmise.
    $quiz->questions()->sync([$question->id => ['position' => 1]]);
    $student = courseStudent($course);
    $this->actingAs($student)->post(route('apprenant.courses.quiz.start', [$course, $lesson]));
    $this->actingAs($student)->get(route('apprenant.courses.learn', [$course, $lesson]))->assertOk()
        ->assertInertia(fn ($page) => $page->where('lesson.quiz.open_attempt.questions.0.type', $type)->missing('lesson.quiz.open_attempt.questions.0.correct'));

    $attempt = QuizAttempt::query()->firstOrFail();
    $this->actingAs($student)->post(route('apprenant.courses.quiz.submit', $attempt), ['answers' => [$question->ulid => $right($question)]]);
    expect($attempt->refresh())->percent->toBe(100)->passed->toBeTrue();
})->with('types');

it('attend la note du formateur pour une réponse rédigée', function () {
    $course = courseFixture();
    $lesson = lessonOf($course, LessonType::Quiz);
    $admin = userWithRole('super-admin');
    $this->actingAs($admin)->post(route('formateur.courses.questions.store', $course->ulid), ['type' => 'essay', 'prompt' => 'Expliquez la mutualité.', 'points' => 10])
        ->assertSessionHasNoErrors();
    $essay = CourseQuestion::query()->where('type', 'essay')->firstOrFail();
    $lesson->quiz()->firstOrFail()->questions()->sync([$essay->id => ['position' => 1]]);

    $student = courseStudent($course);
    $this->actingAs($student)->post(route('apprenant.courses.quiz.start', [$course, $lesson]));
    $attempt = QuizAttempt::query()->firstOrFail();
    $this->actingAs($student)->post(route('apprenant.courses.quiz.submit', $attempt), ['answers' => [$essay->ulid => 'Une solidarité organisée.']]);
    expect($attempt->refresh())->passed->toBeNull()->percent->toBeNull();

    $this->actingAs($admin)->get(route('formateur.assignments.index'))->assertInertia(fn ($page) => $page->has('quizAttempts', 1));
    $this->actingAs($student)->put(route('formateur.quiz.review', $attempt), ['marks' => [$essay->ulid => ['points' => 10]]])->assertForbidden();
    $this->actingAs($admin)->put(route('formateur.quiz.review', $attempt), ['marks' => [$essay->ulid => ['points' => 9, 'comment' => 'Bien.']]])->assertSessionHasNoErrors();
    expect($attempt->refresh())->percent->toBe(90)->passed->toBeTrue();
});

it('refuse une question incomplète', function () {
    $course = courseFixture();
    $this->actingAs(userWithRole('super-admin'))
        ->post(route('formateur.courses.questions.store', $course->ulid), ['type' => 'fill_blank', 'prompt' => 'Complétez la phrase.', 'points' => 1, 'details' => ['text' => 'Aucun trou ici.']])
        ->assertSessionHasErrors('details.text');
});
