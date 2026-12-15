<?php

declare(strict_types=1);

namespace App\Modules\Cours\Services;

use App\Models\User;
use App\Modules\Cours\Enums\EnrollmentSource;
use App\Modules\Cours\Models\Course;
use App\Modules\Cours\Models\CourseEnrollment;
use App\Modules\Cours\Models\CourseLesson;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Contrôle d'accès aux cours, leçons et fichiers (refus par défaut, CDC §20).
 *
 *  - équipe (permission lms.course.view / manage) et formateurs du cours : tout le contenu, sans inscription ;
 *  - leçon d'aperçu : tout le monde ;
 *  - sinon : inscription active, non expirée, et leçon déjà diffusée (drip).
 *  - cours réservé à une cohorte : un inscrit actif de la cohorte est inscrit automatiquement
 *    (source « cohorte ») ; s'il perd sa place dans la cohorte, il perd l'accès.
 */
class CourseAccess
{
    public function __construct(
        private readonly CohortAccess $cohorts,
        private readonly EnrollmentService $enrollments,
    ) {}

    public function canManage(?User $user, Course $course): bool
    {
        if ($user === null) {
            return false;
        }

        return $user->hasRole('super-admin') || $user->can('lms.course.manage') || $course->isTaughtBy($user);
    }

    /** Peut voir tout le contenu sans inscription (prévisualisation, LMS-CRS-06). */
    public function isStaffViewer(?User $user, Course $course): bool
    {
        return $user !== null && ($this->canManage($user, $course) || $user->can('lms.course.view'));
    }

    /** Inscription utilisable (active, non expirée, cohorte toujours valide), créée au besoin pour un inscrit de cohorte. */
    public function enrollmentFor(?User $user, Course $course): ?CourseEnrollment
    {
        if ($user === null) {
            return null;
        }

        $enrollment = CourseEnrollment::query()->where('course_id', $course->id)->where('user_id', $user->id)->first();

        if ($course->isCohortOnly()) {
            $inCohort = $this->cohorts->hasActiveEnrollment($user->id, (string) $course->cohort_ulid);
            if ($enrollment !== null && $enrollment->source === EnrollmentSource::Cohort && ! $inCohort) {
                return null;
            }
            if ($inCohort && ($enrollment === null || ! $enrollment->isUsable())) {
                $enrollment = $this->enrollments->enroll($course, $user, EnrollmentSource::Cohort);
            }
        }

        // Abonnement actif couvrant ce cours (module Abonnements, facultatif).
        $subscriptionClass = '\App\Modules\Abonnements\Services\SubscriptionAccess';
        if (($enrollment === null || ! $enrollment->isUsable()) && class_exists($subscriptionClass)
            && app($subscriptionClass)->grants($user, $course->ulid)) {
            $enrollment = $this->enrollments->enroll($course, $user, EnrollmentSource::Subscription);
        }

        return $enrollment !== null && $enrollment->isUsable() ? $enrollment : null;
    }

    /** Date de diffusion d'une leçon pour cet inscrit (null = disponible). */
    public function availableAt(CourseLesson $lesson, ?CourseEnrollment $enrollment): ?Carbon
    {
        if ($enrollment === null) {
            return null;
        }
        $at = collect([$lesson->available_on, $lesson->drip_days ? $enrollment->enrolled_at->copy()->addDays($lesson->drip_days) : null])->filter()->max();

        return $at?->isFuture() ? $at : null;
    }

    /**
     * Cours à suivre dans l'ordre : leçons placées après la première leçon obligatoire non terminée.
     *
     * @return list<int>
     */
    public function blockedLessonIds(Course $course, ?CourseEnrollment $enrollment): array
    {
        if (! $course->is_sequential || $enrollment === null) {
            return [];
        }
        $done = DB::table('course_lesson_progress')->where('enrollment_id', $enrollment->id)->pluck('lesson_id')->all();
        $ordered = $course->chapters()->with('lessons')->get()->flatMap(fn ($c) => $c->lessons)->values();
        $first = $ordered->search(fn (CourseLesson $l) => $l->is_required && ! in_array($l->id, $done, true));

        return $first === false ? [] : $ordered->slice($first + 1)->reject(fn (CourseLesson $l) => in_array($l->id, $done, true))->pluck('id')->values()->all();
    }

    /**
     * État d'une leçon : 'open', 'drip' (pas encore diffusée), 'sequence' (leçon précédente à terminer)
     * ou 'locked' (inscription requise).
     *
     * @param  ?list<int>  $blocked  leçons bloquées déjà calculées (évite une requête par leçon)
     */
    public function lessonState(CourseLesson $lesson, ?CourseEnrollment $enrollment, bool $staff, ?array $blocked = null): string
    {
        if ($staff || $lesson->is_preview) {
            return 'open';
        }
        if ($enrollment === null) {
            return 'locked';
        }

        if ($this->availableAt($lesson, $enrollment) !== null) {
            return 'drip';
        }

        return in_array($lesson->id, $blocked ?? $this->blockedLessonIds($lesson->course, $enrollment), true) ? 'sequence' : 'open';
    }

    public function canOpenLesson(?User $user, CourseLesson $lesson): bool
    {
        $course = $lesson->course;
        $staff = $this->isStaffViewer($user, $course);
        if (! $staff && ! $course->isPublished()) {
            return false;
        }

        return $this->lessonState($lesson, $staff ? null : $this->enrollmentFor($user, $course), $staff) === 'open';
    }
}
