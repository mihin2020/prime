<?php

declare(strict_types=1);

namespace App\Modules\Cours\Services;

use App\Core\Events\LearningCompleted;
use App\Modules\Cours\Enums\LessonType;
use App\Modules\Cours\Models\Course;
use App\Modules\Cours\Models\CourseEnrollment;
use App\Modules\Cours\Models\CourseLesson;
use App\Modules\Cours\Models\CourseQuiz;
use App\Modules\Cours\Models\LessonProgress;
use App\Modules\Cours\Models\QuizAttempt;
use Illuminate\Support\Facades\DB;

/**
 * Progression et achèvement (CDC §9.3, PRG-01 et PRG-02).
 *
 * Le pourcentage porte sur toutes les leçons du cours. Le cours est terminé quand, selon ses
 * critères : toutes les leçons obligatoires sont terminées, les quiz obligatoires réussis et
 * les devoirs obligatoires validés (un quiz ou un devoir n'est « terminé » que réussi / validé).
 * L'événement LearningCompleted est émis une seule fois par inscription (completed_at).
 */
class ProgressService
{
    public function markComplete(CourseEnrollment $enrollment, CourseLesson $lesson): void
    {
        LessonProgress::query()->firstOrCreate(
            ['enrollment_id' => $enrollment->id, 'lesson_id' => $lesson->id],
            ['completed_at' => now()],
        );
        $this->recompute($enrollment);
    }

    /** @return list<int> identifiants des leçons terminées */
    public function completedIds(CourseEnrollment $enrollment): array
    {
        return LessonProgress::query()->where('enrollment_id', $enrollment->id)->pluck('lesson_id')->map(fn ($id) => (int) $id)->all();
    }

    public function recompute(CourseEnrollment $enrollment): void
    {
        $course = Course::query()->findOrFail($enrollment->course_id);
        $lessons = CourseLesson::query()->where('course_id', $course->id)->get(['id', 'type', 'is_required']);
        $done = $this->completedIds($enrollment);

        $percent = $lessons->isEmpty() ? 0 : (int) floor(100 * $lessons->whereIn('id', $done)->count() / $lessons->count());
        $enrollment->forceFill(['progress_percent' => $percent])->save();

        $missing = $lessons->filter(function (CourseLesson $l) use ($course, $done): bool {
            if (! $l->is_required || in_array($l->id, $done, true)) {
                return false;
            }

            return match ($l->type) {
                LessonType::Quiz => $course->require_quizzes,
                LessonType::Assignment => $course->require_assignments,
                default => $course->require_all_lessons,
            };
        });

        // Sans aucun critère actif, le cours est terminé quand toutes ses leçons le sont.
        $noCriteria = ! $course->require_all_lessons && ! $course->require_quizzes && ! $course->require_assignments;
        $complete = $lessons->isNotEmpty() && ($noCriteria ? $percent === 100 : $missing->isEmpty());

        if (! $complete || $enrollment->completed_at !== null) {
            return;
        }

        // Écriture conditionnelle : un seul processus gagne, l'événement n'est émis qu'une fois.
        $won = DB::table('course_enrollments')->where('id', $enrollment->id)->whereNull('completed_at')
            ->update(['completed_at' => now(), 'updated_at' => now()]);
        if ($won !== 1) {
            return;
        }
        $enrollment->refresh();

        $instructor = $course->instructors()->first();
        event(new LearningCompleted(
            userId: $enrollment->user_id,
            subjectType: Course::PURCHASABLE_TYPE,
            subjectUlid: $course->ulid,
            title: $course->title,
            instructorName: $instructor?->name,
            hours: $course->duration_minutes ? round($course->duration_minutes / 60, 1) : null,
            score: $this->finalScore($course, $enrollment->user_id),
            kind: $course->recognition->value,
            templateUlid: $course->certificate_template_ulid,
        ));
    }

    /** Moyenne des meilleures notes (%) obtenues aux quiz du cours, ou null sans quiz. */
    public function finalScore(Course $course, int $userId): ?float
    {
        $quizIds = CourseQuiz::query()->where('course_id', $course->id)->pluck('id');
        if ($quizIds->isEmpty()) {
            return null;
        }
        $best = QuizAttempt::query()->whereIn('quiz_id', $quizIds)->where('user_id', $userId)->whereNotNull('percent')
            ->groupBy('quiz_id')->selectRaw('MAX(percent) as best')->pluck('best');

        return $best->isEmpty() ? null : round((float) $best->avg(), 1);
    }
}
