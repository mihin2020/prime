<?php

use App\Core\Events\LearningCompleted;
use App\Modules\Cours\Enums\EnrollmentSource;
use App\Modules\Cours\Enums\LessonType;
use App\Modules\Cours\Models\CourseEnrollment;
use App\Modules\Cours\Models\CourseReview;
use App\Modules\Cours\Models\QuizAttempt;
use App\Modules\Cours\Models\Submission;
use App\Modules\Cours\Services\EnrollmentService;
use App\Modules\Cours\Services\ProgressService;
use Illuminate\Support\Facades\Event;

require_once __DIR__.'/helpers.php';

it('n’envoie jamais les bonnes réponses avant la soumission', function () {
    $course = courseFixture();
    $student = userWithRole('student');
    app(EnrollmentService::class)->enroll($course, $student, EnrollmentSource::Free);
    $quizLesson = lessonOf($course, LessonType::Quiz);

    $this->actingAs($student)->post(route('apprenant.courses.quiz.start', [$course, $quizLesson]))->assertRedirect();
    $response = $this->actingAs($student)->get(route('apprenant.courses.learn', [$course, $quizLesson]))->assertOk()
        ->assertInertia(fn ($page) => $page->has('lesson.quiz.open_attempt.questions', 2)
            ->missing('lesson.quiz.open_attempt.questions.0.correct')
            ->missing('lesson.quiz.open_attempt.questions.1.correct'));
    expect($response->getContent())->not->toContain('"correct"')->not->toContain('CSU');
});

it('corrige le quiz côté serveur et limite le nombre de tentatives', function () {
    $course = courseFixture();
    $student = userWithRole('student');
    app(EnrollmentService::class)->enroll($course, $student, EnrollmentSource::Free);
    $quizLesson = lessonOf($course, LessonType::Quiz);
    [$q1, $q2] = $course->questions()->orderBy('id')->get()->all();

    // Tentative 1 : une seule bonne réponse sur deux → 50 %, échec.
    $this->actingAs($student)->post(route('apprenant.courses.quiz.start', [$course, $quizLesson]));
    $attempt = QuizAttempt::query()->latest('id')->firstOrFail();
    $this->actingAs($student)->post(route('apprenant.courses.quiz.submit', $attempt), ['answers' => [$q1->ulid => 'a', $q2->ulid => 'cmu']]);
    expect($attempt->fresh()->percent)->toBe(50)->and($attempt->fresh()->passed)->toBeFalse();

    // Tentative 2 : réponse courte insensible à la casse et aux accents → 100 %.
    $this->actingAs($student)->post(route('apprenant.courses.quiz.start', [$course, $quizLesson]));
    $attempt2 = QuizAttempt::query()->latest('id')->firstOrFail();
    expect($attempt2->id)->not->toBe($attempt->id);
    $this->actingAs($student)->post(route('apprenant.courses.quiz.submit', $attempt2), ['answers' => [$q1->ulid => 'a', $q2->ulid => ' csu ']]);
    expect($attempt2->fresh()->passed)->toBeTrue()->and($attempt2->fresh()->percent)->toBe(100);

    // Re-soumettre une tentative fermée ne change rien ; plus de 3e tentative (max 2).
    $this->actingAs($student)->post(route('apprenant.courses.quiz.submit', $attempt), ['answers' => [$q1->ulid => 'a', $q2->ulid => 'csu']]);
    expect($attempt->fresh()->percent)->toBe(50);
    $this->actingAs($student)->post(route('apprenant.courses.quiz.start', [$course, $quizLesson]))->assertSessionHasErrors('quiz');
    expect(QuizAttempt::query()->count())->toBe(2);

    // Un autre apprenant ne peut pas soumettre la tentative.
    $this->actingAs(userWithRole('student'))->post(route('apprenant.courses.quiz.submit', $attempt2), ['answers' => []])->assertForbidden();
});

it('calcule la progression et émet LearningCompleted une seule fois', function () {
    Event::fake([LearningCompleted::class]);
    $course = courseFixture(['recognition' => 'attendance']);
    $trainer = userWithRole('instructor', ['name' => 'Aissata Aisha BELEM']);
    $course->instructors()->attach($trainer->id, ['is_primary' => true]);
    $student = userWithRole('student');
    $enrollment = app(EnrollmentService::class)->enroll($course, $student, EnrollmentSource::Free);
    [$q1, $q2] = $course->questions()->orderBy('id')->get()->all();

    $this->actingAs($student)->post(route('apprenant.courses.lessons.complete', [$course, lessonOf($course, LessonType::Video)]));
    $this->actingAs($student)->post(route('apprenant.courses.lessons.complete', [$course, lessonOf($course, LessonType::Text)]));
    expect($enrollment->fresh()->progress_percent)->toBe(50);

    // Un quiz ne se « marque » pas terminé à la main.
    $this->actingAs($student)->post(route('apprenant.courses.lessons.complete', [$course, lessonOf($course, LessonType::Quiz)]))->assertSessionHas('error');

    $this->actingAs($student)->post(route('apprenant.courses.quiz.start', [$course, lessonOf($course, LessonType::Quiz)]));
    $this->actingAs($student)->post(route('apprenant.courses.quiz.submit', QuizAttempt::query()->firstOrFail()), ['answers' => [$q1->ulid => 'a', $q2->ulid => 'CSU']]);
    expect($enrollment->fresh()->progress_percent)->toBe(75)->and($enrollment->fresh()->completed_at)->toBeNull();

    $this->actingAs($student)->post(route('apprenant.courses.assignments.submit', [$course, lessonOf($course, LessonType::Assignment)]), ['content' => 'Ma carte.']);
    $this->actingAs($trainer)->put(route('formateur.assignments.grade', Submission::query()->firstOrFail()), ['action' => 'grade', 'score' => 14]);

    expect($enrollment->fresh()->progress_percent)->toBe(100)->and($enrollment->fresh()->completed_at)->not->toBeNull();
    Event::assertDispatchedTimes(LearningCompleted::class, 1);
    Event::assertDispatched(LearningCompleted::class, fn (LearningCompleted $e) => $e->userId === $student->id && $e->subjectType === 'course'
        && $e->subjectUlid === $course->ulid && $e->kind === 'attendance' && $e->instructorName === 'Aissata Aisha BELEM' && $e->hours === 2.0 && $e->score === 100.0);

    // Repasser une leçon ou recalculer ne réémet pas l'événement.
    $this->actingAs($student)->post(route('apprenant.courses.lessons.complete', [$course, lessonOf($course, LessonType::Text)]));
    app(ProgressService::class)->recompute($enrollment->fresh());
    Event::assertDispatchedTimes(LearningCompleted::class, 1);
});

it('demande une nouvelle remise puis accepte le nouveau dépôt', function () {
    $course = courseFixture();
    $trainer = userWithRole('instructor');
    $course->instructors()->attach($trainer->id);
    $student = userWithRole('student');
    app(EnrollmentService::class)->enroll($course, $student, EnrollmentSource::Free);
    $lesson = lessonOf($course, LessonType::Assignment);

    $this->actingAs($student)->post(route('apprenant.courses.assignments.submit', [$course, $lesson]), ['content' => 'Première version.']);
    $submission = Submission::query()->firstOrFail();
    $this->actingAs($trainer)->put(route('formateur.assignments.grade', $submission), ['action' => 'resubmit', 'feedback' => 'Ajoutez les priorités.']);
    expect($submission->fresh()->status->value)->toBe('resubmit');

    $this->actingAs($student)->post(route('apprenant.courses.assignments.submit', [$course, $lesson]), ['content' => 'Deuxième version.']);
    expect($submission->fresh()->attempt)->toBe(2)->and($submission->fresh()->status->value)->toBe('submitted');
    $this->actingAs($trainer)->get(route('formateur.assignments.index'))->assertOk()
        ->assertInertia(fn ($page) => $page->component('Formateur/Cours/Corrections')->where('selected.content', 'Deuxième version.'));
});

it('n’autorise l’avis qu’aux inscrits et le soumet à modération', function () {
    $course = courseFixture();
    $student = userWithRole('student');
    $this->actingAs($student)->post(route('cours.reviews.store', $course), ['rating' => 5, 'comment' => 'Très clair.'])->assertForbidden();

    app(EnrollmentService::class)->enroll($course, $student, EnrollmentSource::Free);
    $this->actingAs($student)->post(route('cours.reviews.store', $course), ['rating' => 5, 'comment' => 'Très clair.'])->assertSessionHasNoErrors();
    $review = CourseReview::query()->firstOrFail();
    expect($review->status->value)->toBe('pending');

    $admin = userWithRole('super-admin');
    $this->actingAs($admin)->put(route('admin.courses.reviews.moderate', $review), ['status' => 'approved'])->assertSessionHasNoErrors();
    $this->get(route('cours.show', $course->slug))->assertInertia(fn ($page) => $page->has('reviews', 1)->where('course.rating', 5));
});

it('enregistre la note personnelle et la reprise à la dernière leçon', function () {
    $course = courseFixture();
    $student = userWithRole('student');
    $enrollment = app(EnrollmentService::class)->enroll($course, $student, EnrollmentSource::Free);
    $text = lessonOf($course, LessonType::Text);

    $this->actingAs($student)->get(route('apprenant.courses.learn', [$course, $text]))->assertOk();
    $this->actingAs($student)->put(route('apprenant.courses.lessons.note', [$course, $text]), ['body' => 'Revoir la différence assurance / assistance.']);
    expect(CourseEnrollment::query()->find($enrollment->id)->last_lesson_id)->toBe($text->id);
    $this->actingAs($student)->get(route('apprenant.courses.learn', $course))
        ->assertInertia(fn ($page) => $page->where('lesson.ulid', $text->ulid)->where('note', 'Revoir la différence assurance / assistance.')
            ->where('lesson.content', fn ($html) => ! str_contains((string) $html, '<script')));
});
