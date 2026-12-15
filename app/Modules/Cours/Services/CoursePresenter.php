<?php

declare(strict_types=1);

namespace App\Modules\Cours\Services;

use App\Models\User;
use App\Modules\Cours\Enums\LessonType;
use App\Modules\Cours\Enums\ReviewStatus;
use App\Modules\Cours\Models\Course;
use App\Modules\Cours\Models\CourseEnrollment;
use App\Modules\Cours\Models\CourseLesson;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

/** Mise en forme des cours pour les pages Inertia et les flux publics. */
class CoursePresenter
{
    private const COLORS = ['#0A325D', '#1F4E5F', '#6E5013', '#0F4479', '#2C3E66', '#8A6516'];

    public function __construct(private readonly CourseAccess $access) {}

    /** Ajoute la note moyenne, le nombre d'avis publiés, de leçons et d'inscrits. @param Builder<Course> $query */
    public static function withStats(Builder $query): Builder
    {
        return $query
            ->withAvg(['reviews as rating_avg' => fn ($q) => $q->where('status', ReviewStatus::Approved->value)], 'rating')
            ->withCount([
                'reviews as reviews_count' => fn ($q) => $q->where('status', ReviewStatus::Approved->value),
                'lessons as lessons_count',
                'enrollments as students_count',
            ]);
    }

    public static function duration(?int $minutes): ?string
    {
        if (! $minutes) {
            return null;
        }
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return $h === 0 ? $m.' min' : ($m === 0 ? $h.' h' : $h.' h '.str_pad((string) $m, 2, '0', STR_PAD_LEFT));
    }

    /** @return array<string, mixed> carte de catalogue (maquette Catalogue) */
    public function card(Course $course): array
    {
        $attrs = $course->getAttributes();
        $rating = isset($attrs['rating_avg']) ? round((float) $attrs['rating_avg'], 1) : null;

        return [
            'ulid' => $course->ulid,
            'title' => $course->title,
            'slug' => $course->slug,
            'subtitle' => $course->subtitle,
            'level' => $course->level->value,
            'level_label' => $course->level->label(),
            'category' => $course->relationLoaded('category') ? $course->category?->name : null,
            'price' => $course->price,
            'compare_at_price' => $course->compare_at_price,
            'price_label' => $course->priceLabel(),
            'is_free' => $course->isFree(),
            'rating' => $rating,
            'reviews_count' => (int) ($attrs['reviews_count'] ?? 0),
            'lessons_count' => (int) ($attrs['lessons_count'] ?? 0),
            'students_count' => (int) ($attrs['students_count'] ?? 0),
            'duration' => self::duration($course->duration_minutes),
            'visual_url' => $course->visual_path ? Storage::disk('public')->url($course->visual_path) : null,
            'color' => self::COLORS[$course->id % count(self::COLORS)],
            'cohort_only' => $course->isCohortOnly(),
            'url' => route('cours.show', $course->slug),
        ];
    }

    /** @return array{name: string, initials: string, job_title: ?string} */
    public function instructor(User $user): array
    {
        return ['name' => $user->name, 'initials' => $user->initials(), 'job_title' => $user->job_title];
    }

    /**
     * Curriculum avec l'état de chaque leçon pour cet utilisateur.
     *
     * @param  list<int>  $completed
     * @return list<array<string, mixed>>
     */
    public function curriculum(Course $course, ?CourseEnrollment $enrollment, bool $staff, array $completed = []): array
    {
        $course->loadMissing('chapters.lessons');
        $n = 0;
        $blocked = $staff ? [] : $this->access->blockedLessonIds($course, $enrollment);

        return $course->chapters->map(function ($chapter, $ci) use ($blocked, $enrollment, $staff, $completed, &$n): array {
            $lessons = $chapter->lessons->map(function (CourseLesson $l) use ($blocked, $enrollment, $staff, $completed, &$n): array {
                $n++;
                $available = $this->access->availableAt($l, $enrollment);

                return [
                    'ulid' => $l->ulid,
                    'number' => $n,
                    'title' => $l->title,
                    'type' => $l->type->value,
                    'type_label' => $l->type->label(),
                    'duration' => self::duration($l->duration_minutes),
                    'is_preview' => $l->is_preview,
                    'is_required' => $l->is_required,
                    'state' => $this->access->lessonState($l, $enrollment, $staff, $blocked),
                    'available_at' => $available?->toIso8601String(),
                    'completed' => in_array($l->id, $completed, true),
                ];
            })->values()->all();

            return [
                'ulid' => $chapter->ulid,
                'number' => $ci + 1,
                'title' => $chapter->title,
                'summary' => $chapter->summary,
                'lessons' => $lessons,
                'done' => count(array_filter($lessons, fn ($l) => $l['completed'])),
                'minutes' => (int) $chapter->lessons->sum('duration_minutes'),
            ];
        })->values()->all();
    }

    public static function lessonIconType(LessonType $type): string
    {
        return $type->value;
    }
}
