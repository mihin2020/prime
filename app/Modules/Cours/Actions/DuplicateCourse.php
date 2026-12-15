<?php

declare(strict_types=1);

namespace App\Modules\Cours\Actions;

use App\Modules\Cours\Enums\CourseStatus;
use App\Modules\Cours\Models\Course;
use App\Modules\Cours\Models\CourseLesson;
use App\Modules\Cours\Models\CourseQuestion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Duplication complète d'un cours (LMS-CRS-04) : fiche, formateurs, chapitres, leçons,
 * banque de questions, quiz et devoirs. Les fichiers privés sont copiés (aucun partage de
 * chemin entre deux cours). Le nouveau cours est un brouillon ; inscriptions et avis ne sont pas copiés.
 */
class DuplicateCourse
{
    public function handle(Course $source): Course
    {
        return DB::transaction(function () use ($source): Course {
            $source->load(['instructors', 'chapters.lessons.quiz.questions', 'chapters.lessons.assignment', 'questions']);

            $copy = $source->replicate(['ulid', 'slug', 'status', 'published_at', 'submitted_at', 'review_note', 'is_featured']);
            $copy->title = Str::limit($source->title.' (copie)', 150, '');
            $copy->slug = $this->uniqueSlug($source->slug.'-copie');
            $copy->status = CourseStatus::Draft;
            $copy->is_featured = false;
            $copy->save();
            $copy->instructors()->sync($source->instructors->mapWithKeys(fn ($u) => [$u->id => ['is_primary' => (bool) $u->pivot->is_primary]])->all());

            $questionMap = [];
            foreach ($source->questions as $q) {
                /** @var CourseQuestion $nq */
                $nq = $q->replicate(['ulid']);
                $nq->course_id = $copy->id;
                $nq->save();
                $questionMap[$q->id] = $nq->id;
            }

            foreach ($source->chapters as $chapter) {
                $nc = $chapter->replicate(['ulid']);
                $nc->course_id = $copy->id;
                $nc->save();
                foreach ($chapter->lessons as $lesson) {
                    $this->copyLesson($lesson, $copy->id, $nc->id, $questionMap);
                }
            }

            return $copy;
        });
    }

    /**
     * Copie une leçon avec son quiz, son devoir et ses fichiers privés.
     *
     * @param  ?array<int, int>  $questionMap  ancienne question => nouvelle ; null = même banque de questions
     */
    public function copyLesson(CourseLesson $lesson, int $courseId, int $chapterId, ?array $questionMap = null): CourseLesson
    {
        $files = fn (?array $list) => collect($list ?? [])
            ->map(fn ($f) => [...$f, 'path' => $this->copyFile($f['path'])])->filter(fn ($f) => $f['path'] !== null)->values()->all();

        $nl = $lesson->replicate(['ulid']);
        $nl->forceFill(['course_id' => $courseId, 'chapter_id' => $chapterId, 'file_path' => $this->copyFile($lesson->file_path), 'attachments' => $files($lesson->attachments) ?: null])->save();
        if ($lesson->quiz) {
            $nq = $lesson->quiz->replicate(['ulid']);
            $nq->forceFill(['course_id' => $courseId, 'lesson_id' => $nl->id])->save();
            $nq->questions()->sync($lesson->quiz->questions->mapWithKeys(fn ($q) => [$questionMap[$q->id] ?? $q->id => ['position' => $q->pivot->position]])->all());
        }
        if ($lesson->assignment) {
            $na = $lesson->assignment->replicate(['ulid']);
            $na->forceFill(['course_id' => $courseId, 'lesson_id' => $nl->id, 'attachments' => $files($lesson->assignment->attachments)])->save();
        }

        return $nl;
    }

    private function copyFile(?string $path): ?string
    {
        $disk = Storage::disk('local');
        if ($path === null || ! $disk->exists($path)) {
            return null;
        }
        $new = dirname($path).'/'.Str::random(40).'.'.pathinfo($path, PATHINFO_EXTENSION);
        $disk->copy($path, $new);

        return $new;
    }

    private function uniqueSlug(string $base): string
    {
        $slug = Str::limit($base, 160, '');
        $i = 2;
        while (Course::withTrashed()->where('slug', $slug)->exists()) {
            $slug = Str::limit($base, 160, '').'-'.$i++;
        }

        return $slug;
    }
}
