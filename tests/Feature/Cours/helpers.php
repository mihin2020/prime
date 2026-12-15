<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Cours\Enums\CourseStatus;
use App\Modules\Cours\Enums\EnrollmentSource;
use App\Modules\Cours\Enums\LessonType;
use App\Modules\Cours\Enums\QuestionType;
use App\Modules\Cours\Enums\VideoSource;
use App\Modules\Cours\Models\Course;
use App\Modules\Cours\Models\CourseLesson;
use App\Modules\Cours\Services\EnrollmentService;

/** Fonctions d'aide des tests du module Cours (chargées par require_once). */
if (! function_exists('courseFixture')) {
    /**
     * Cours publié : chapitre 1 = vidéo d'aperçu + lecture ; chapitre 2 = quiz (2 questions) + devoir.
     */
    function courseFixture(array $attributes = []): Course
    {
        static $n = 0;
        $n++;
        $course = new Course([
            'title' => 'Introduction à la protection sociale '.$n,
            'slug' => 'introduction-protection-sociale-'.$n,
            'subtitle' => 'Assurance, assistance, services sociaux.',
            'price' => 0,
            'level' => 'beginner',
            'language' => 'fr',
            'duration_minutes' => 120,
            ...$attributes,
        ]);
        $course->status = CourseStatus::Published;
        $course->save();

        $c1 = $course->chapters()->create(['title' => 'Les fondamentaux', 'position' => 1]);
        $c2 = $course->chapters()->create(['title' => 'Évaluation', 'position' => 2]);
        $lesson = fn ($chapter, $pos, LessonType $type, string $title, array $extra = []) => CourseLesson::query()->create([
            'course_id' => $course->id, 'chapter_id' => $chapter->id, 'type' => $type, 'title' => $title, 'position' => $pos, ...$extra,
        ]);
        $lesson($c1, 1, LessonType::Video, 'Qu’est-ce que la protection sociale ?', ['video_source' => VideoSource::Youtube, 'video_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ', 'is_preview' => true]);
        $lesson($c1, 2, LessonType::Text, 'Assurance, assistance et services sociaux', ['content' => '<p>Trois mécanismes.</p><script>alert(1)</script>']);
        $quizLesson = $lesson($c2, 1, LessonType::Quiz, 'Quiz : les bases');
        $assignmentLesson = $lesson($c2, 2, LessonType::Assignment, 'Devoir : la carte de mon pays');

        $quiz = $quizLesson->quiz()->create(['course_id' => $course->id, 'pass_percent' => 70, 'max_attempts' => 2, 'show_answers' => 'after_submit']);
        $q1 = $course->questions()->create(['type' => QuestionType::Single, 'prompt' => 'Une caisse de sécurité sociale est financée par :', 'points' => 1,
            'options' => [['key' => 'a', 'text' => 'Les cotisations'], ['key' => 'b', 'text' => 'Les dons']], 'correct' => ['a']]);
        $q2 = $course->questions()->create(['type' => QuestionType::Short, 'prompt' => 'Sigle de la couverture sanitaire universelle ?', 'points' => 1, 'correct' => ['CSU']]);
        $quiz->questions()->attach([$q1->id => ['position' => 1], $q2->id => ['position' => 2]]);

        $assignmentLesson->assignment()->create(['course_id' => $course->id, 'grading' => 'score', 'pass_score' => 10, 'allow_text' => true, 'max_files' => 3]);

        return $course->fresh();
    }

    function lessonOf(Course $course, LessonType $type): CourseLesson
    {
        return CourseLesson::query()->where('course_id', $course->id)->where('type', $type->value)->orderBy('id')->firstOrFail();
    }
}

if (! function_exists('courseStudent')) {
    /** Apprenant inscrit au cours. */
    function courseStudent(Course $course): User
    {
        $student = userWithRole('student');
        app(EnrollmentService::class)->enroll($course, $student, EnrollmentSource::Free);

        return $student;
    }
}
