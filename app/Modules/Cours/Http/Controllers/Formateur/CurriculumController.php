<?php

declare(strict_types=1);

namespace App\Modules\Cours\Http\Controllers\Formateur;

use App\Modules\Cours\Actions\DuplicateCourse;
use App\Modules\Cours\Enums\GradingMode;
use App\Modules\Cours\Enums\LessonType;
use App\Modules\Cours\Enums\VideoSource;
use App\Modules\Cours\Http\Requests\LessonRequest;
use App\Modules\Cours\Models\Course;
use App\Modules\Cours\Models\CourseChapter;
use App\Modules\Cours\Models\CourseLesson;
use App\Modules\Cours\Services\CoursePresenter;
use App\Modules\Cours\Services\LessonMeetings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** Curriculum : chapitres et leçons ordonnés (CDC §8.3, maquette FormateurCurriculum). */
class CurriculumController
{
    use AuthorizesCourse;

    public function show(Request $request, Course $course): Response
    {
        $this->authorizeCourse($request->user(), $course);
        $course->load(['chapters.lessons.assignment', 'chapters.lessons.quiz' => fn ($q) => $q->withCount('questions')]);
        $totalMinutes = 0;
        $meetings = app(LessonMeetings::class);
        $tracked = $meetings->trackedIds($course->chapters->flatMap(fn ($c) => $c->lessons->pluck('id')));

        return Inertia::render('Formateur/Cours/Curriculum', [
            'space' => $this->space($request->user()),
            'course' => [
                'ulid' => $course->ulid,
                'title' => $course->title,
                'status' => $course->status->value,
                'status_label' => $course->status->label(),
                'status_tone' => $course->status->tone(),
                'public_url' => route('cours.show', $course->slug),
            ],
            'canPublish' => $request->user()->can('lms.course.manage') && $request->user()->can('lms.course.publish'),
            'types' => LessonType::options(),
            'liveProvider' => $meetings->providerLabel(),
            'chapters' => $course->chapters->map(function (CourseChapter $c) use (&$totalMinutes, $course, $tracked) {
                return [
                    'ulid' => $c->ulid,
                    'title' => $c->title,
                    'summary' => $c->summary,
                    'lessons' => $c->lessons->map(function (CourseLesson $l) use (&$totalMinutes, $course, $tracked) {
                        $totalMinutes += (int) $l->duration_minutes;

                        return [
                            'ulid' => $l->ulid,
                            'title' => $l->title,
                            'type' => $l->type->value,
                            'type_label' => $l->type->label(),
                            'summary' => $l->summary,
                            'content' => $l->content,
                            'video_source' => $l->video_source?->value,
                            'video_url' => $l->video_url,
                            'file_name' => $l->file_name,
                            'external_url' => $l->external_url,
                            'live_starts_at' => $l->live_starts_at?->format('Y-m-d\TH:i'),
                            'auto_meeting' => in_array($l->id, $tracked, true),
                            'duration_minutes' => $l->duration_minutes,
                            'duration' => CoursePresenter::duration($l->duration_minutes),
                            'is_preview' => $l->is_preview,
                            'is_required' => $l->is_required,
                            'drip_days' => $l->drip_days,
                            'available_on' => $l->available_on?->format('Y-m-d\TH:i'),
                            'attachments' => array_column($l->attachments ?? [], 'name'),
                            'questions_count' => $l->quiz ? (int) $l->quiz->getAttribute('questions_count') : null,
                            'assignment' => $l->assignment ? [
                                'instructions' => $l->assignment->instructions,
                                'due_at' => $l->assignment->due_at?->format('Y-m-d\TH:i'),
                                'grading' => $l->assignment->grading->value,
                                'pass_score' => $l->assignment->pass_score,
                                'allow_text' => $l->assignment->allow_text,
                                'max_files' => $l->assignment->max_files,
                                'attachments' => collect($l->assignment->attachments ?? [])->pluck('name')->values(),
                            ] : null,
                            'quiz_url' => $l->quiz ? route('formateur.courses.quiz.edit', [$course->ulid, $l->ulid]) : null,
                        ];
                    })->values(),
                ];
            })->values(),
            'totals' => ['chapters' => $course->chapters->count(), 'lessons' => $course->chapters->sum(fn ($c) => $c->lessons->count()), 'minutes' => $totalMinutes],
        ]);
    }

    public function storeChapter(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeCourse($request->user(), $course);
        $data = $request->validate(['title' => ['required', 'string', 'min:3', 'max:150'], 'summary' => ['nullable', 'string', 'max:500']]);
        $course->chapters()->create([...$data, 'position' => (int) $course->chapters()->max('position') + 1]);

        return back()->with('success', 'Module ajouté.');
    }

    public function updateChapter(Request $request, CourseChapter $chapter): RedirectResponse
    {
        $this->authorizeCourse($request->user(), $chapter->course);
        $chapter->update($request->validate(['title' => ['required', 'string', 'min:3', 'max:150'], 'summary' => ['nullable', 'string', 'max:500']]));

        return back()->with('success', 'Module modifié.');
    }

    /** Supprime le chapitre et définitivement ses leçons (LMS-CUR-02), fichiers privés compris. */
    public function destroyChapter(Request $request, CourseChapter $chapter): RedirectResponse
    {
        $this->authorizeCourse($request->user(), $chapter->course);
        $lessons = $chapter->lessons()->with('assignment')->get();
        DB::transaction(function () use ($chapter, $lessons): void {
            $lessons->each(function (CourseLesson $l): void {
                app(LessonMeetings::class)->forget($l);
                $this->deleteFiles($l);
            });
            $chapter->delete();
        });

        return back()->with('success', "Module supprimé avec {$lessons->count()} leçon(s).");
    }

    public function moveChapter(Request $request, CourseChapter $chapter): RedirectResponse
    {
        $this->authorizeCourse($request->user(), $chapter->course);
        $this->move(CourseChapter::query()->where('course_id', $chapter->course_id)->orderBy('position')->orderBy('id')->get(), $chapter->id, $this->direction($request));

        return back();
    }

    /** Glisser-déposer (LMS-CUR-01 et 04) : ordre des modules et des leçons, y compris d’un module à l’autre. */
    public function reorder(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeCourse($request->user(), $course);
        $data = $request->validate([
            'chapters' => ['required', 'array', 'max:200'],
            'chapters.*.ulid' => ['required', 'string', 'distinct'],
            'chapters.*.lessons' => ['present', 'array', 'max:300'],
            'chapters.*.lessons.*' => ['string', 'distinct'],
        ]);
        $chapters = $course->chapters()->get()->keyBy('ulid');
        $lessons = $course->lessons()->get()->keyBy('ulid');
        // Tout identifiant étranger au cours, ou liste incomplète, est refusé.
        $sentLessons = collect($data['chapters'])->flatMap(fn ($c) => $c['lessons']);
        abort_unless(
            $chapters->keys()->sort()->values()->all() === collect($data['chapters'])->pluck('ulid')->sort()->values()->all()
            && $lessons->keys()->sort()->values()->all() === $sentLessons->sort()->values()->all(),
            422,
        );
        DB::transaction(function () use ($data, $chapters, $lessons): void {
            foreach ($data['chapters'] as $i => $row) {
                $chapter = $chapters[$row['ulid']];
                $chapter->forceFill(['position' => $i + 1])->save();
                foreach ($row['lessons'] as $j => $ulid) {
                    $lessons[$ulid]->forceFill(['chapter_id' => $chapter->id, 'position' => $j + 1])->save();
                }
            }
        });

        return back();
    }

    public function storeLesson(LessonRequest $request, CourseChapter $chapter): RedirectResponse
    {
        $course = $chapter->course;
        $this->authorizeCourse($request->user(), $course);
        $type = $request->lessonType();

        $lesson = DB::transaction(function () use ($request, $chapter, $course, $type): CourseLesson {
            $lesson = new CourseLesson([
                'course_id' => $course->id,
                'chapter_id' => $chapter->id,
                'type' => $type,
                'position' => (int) $chapter->lessons()->max('position') + 1,
            ]);
            $this->fillLesson($lesson, $request, $type);
            $lesson->save();

            if ($type === LessonType::Quiz) {
                $lesson->quiz()->create(['course_id' => $course->id, 'pass_percent' => 80, 'max_attempts' => 3, 'show_answers' => 'after_submit']);
            }
            if ($type === LessonType::Assignment) {
                $this->saveAssignment($lesson, $request);
            }

            return $lesson;
        });

        return $this->withMeeting(back(), $lesson, $request, 'Leçon ajoutée.');
    }

    public function updateLesson(LessonRequest $request, CourseLesson $lesson): RedirectResponse
    {
        $this->authorizeCourse($request->user(), $lesson->course);
        DB::transaction(function () use ($request, $lesson): void {
            $type = $request->lessonType();
            if ($type !== $lesson->type) {
                $this->deleteFiles($lesson, onlyLessonFile: true);
                $lesson->type = $type;
            }
            $this->fillLesson($lesson, $request, $type);
            $lesson->save();
            if ($lesson->type === LessonType::Assignment) {
                $this->saveAssignment($lesson, $request);
            }
        });

        return $this->withMeeting(back(), $lesson->refresh(), $request, 'Leçon enregistrée.');
    }

    /** Copie placée juste après l'original, quiz et devoir compris. */
    public function duplicateLesson(Request $request, CourseLesson $lesson, DuplicateCourse $action): RedirectResponse
    {
        $this->authorizeCourse($request->user(), $lesson->course);
        DB::transaction(function () use ($lesson, $action): void {
            CourseLesson::query()->where('chapter_id', $lesson->chapter_id)->where('position', '>', $lesson->position)->increment('position');
            $copy = $action->copyLesson($lesson, $lesson->course_id, $lesson->chapter_id);
            $copy->forceFill(['title' => Str::limit($lesson->title.' (copie)', 150, ''), 'position' => $lesson->position + 1])->save();
        });

        return back()->with('success', 'Leçon dupliquée.');
    }

    public function destroyLesson(Request $request, CourseLesson $lesson): RedirectResponse
    {
        $this->authorizeCourse($request->user(), $lesson->course);
        app(LessonMeetings::class)->forget($lesson);
        $this->deleteFiles($lesson);
        $lesson->delete();

        return back()->with('success', 'Leçon supprimée.');
    }

    public function moveLesson(Request $request, CourseLesson $lesson): RedirectResponse
    {
        $this->authorizeCourse($request->user(), $lesson->course);
        $this->move(CourseLesson::query()->where('chapter_id', $lesson->chapter_id)->orderBy('position')->orderBy('id')->get(), $lesson->id, $this->direction($request));

        return back();
    }

    // ------------------------------------------------------------------------

    private function direction(Request $request): int
    {
        return $request->validate(['direction' => ['required', 'in:up,down']])['direction'] === 'up' ? -1 : 1;
    }

    /** Échange la position de l'élément avec son voisin (boutons monter / descendre). @param Collection<int, CourseChapter|CourseLesson> $items */
    private function move(Collection $items, int $id, int $delta): void
    {
        $items = $items->values();
        $i = $items->search(fn ($m) => $m->id === $id);
        $j = $i === false ? null : $i + $delta;
        if ($j === null || $j < 0 || $j >= $items->count()) {
            return;
        }
        $swapped = $items->all();
        [$swapped[$i], $swapped[$j]] = [$swapped[$j], $swapped[$i]];
        DB::transaction(function () use ($swapped): void {
            foreach ($swapped as $pos => $model) {
                $model->forceFill(['position' => $pos + 1])->save();
            }
        });
    }

    /** Aligne la réunion de la leçon (création automatique, mise à jour, annulation) puis répond. */
    private function withMeeting(RedirectResponse $response, CourseLesson $lesson, LessonRequest $request, string $success): RedirectResponse
    {
        $error = app(LessonMeetings::class)->sync($lesson, $request->boolean('auto_meeting'));

        return $error ? $response->with('success', $success)->with('error', $error) : $response->with('success', $success);
    }

    private function fillLesson(CourseLesson $lesson, LessonRequest $request, LessonType $type): void
    {
        $data = $request->validated();
        $lesson->fill([
            'title' => $data['title'],
            'summary' => $data['summary'] ?? null,
            'duration_minutes' => $data['duration_minutes'] ?? null,
            'is_preview' => (bool) ($data['is_preview'] ?? false),
            'is_required' => (bool) ($data['is_required'] ?? true),
            'drip_days' => $data['drip_days'] ?? null,
            'available_on' => $data['available_on'] ?? null,
            // Texte, images et consignes accompagnent toute leçon (une vidéo peut avoir son texte).
            'content' => in_array($type, [LessonType::Quiz, LessonType::Assignment], true) ? null : ($data['content'] ?? null),
            'video_source' => $type === LessonType::Video ? $data['video_source'] : null,
            // Pour une séance en direct, « video_url » porte l'adresse du replay (YouTube ou Vimeo).
            'video_url' => ($type === LessonType::Video && ($data['video_source'] ?? null) !== VideoSource::File->value) || $type === LessonType::Live ? ($data['video_url'] ?? null) : null,
            // Séance en direct avec réunion automatique : le lien est posé par le fournisseur (Zoom, Google Meet).
            'external_url' => match ($type) {
                LessonType::Link => $data['external_url'],
                LessonType::Live => $request->boolean('auto_meeting') && app(LessonMeetings::class)->available() ? $lesson->external_url : ($data['external_url'] ?? null),
                default => null,
            },
            'live_starts_at' => $type === LessonType::Live ? ($data['live_starts_at'] ?? null) : null,
        ]);

        if ($type !== LessonType::Assignment) {
            $kept = collect($lesson->attachments ?? []);
            $removed = $kept->only(array_map('intval', $data['remove_attachments'] ?? []));
            Storage::disk('local')->delete($removed->pluck('path')->all());
            $files = [...$kept->except($removed->keys()->all())->values()->all(), ...$this->storeFiles($request, 'cours/lecons')];
            $lesson->forceFill(['attachments' => $files ? array_slice($files, 0, 10) : null]);
        }

        $usesFile = $type === LessonType::Document || ($type === LessonType::Video && ($data['video_source'] ?? null) === VideoSource::File->value);
        if (! $usesFile && $lesson->file_path) {
            $this->deleteFiles($lesson, onlyLessonFile: true);
        }
        if ($usesFile && $request->hasFile('file')) {
            $this->deleteFiles($lesson, onlyLessonFile: true);
            $file = $request->file('file');
            // Disque privé, nom aléatoire (SEC-FILE-02) ; jamais servi directement par le web.
            $lesson->forceFill([
                'file_path' => $file->storeAs('cours/lecons', Str::random(40).'.'.$file->guessExtension(), 'local'),
                'file_name' => mb_substr(basename($file->getClientOriginalName()), 0, 150),
                'file_mime' => $file->getMimeType(),
                'file_size' => $file->getSize(),
            ]);
        }
    }

    private function saveAssignment(CourseLesson $lesson, LessonRequest $request): void
    {
        $data = $request->validated();
        $assignment = $lesson->assignment()->firstOrNew([], ['course_id' => $lesson->course_id]);
        $assignment->fill([
            'course_id' => $lesson->course_id,
            'instructions' => $data['instructions'] ?? null,
            'due_at' => $data['due_at'] ?? null,
            'grading' => $data['grading'] ?? GradingMode::Score->value,
            'pass_score' => $data['pass_score'] ?? 10,
            'allow_text' => (bool) ($data['allow_text'] ?? true),
            'max_files' => $data['max_files'] ?? 3,
        ]);
        $files = [...($assignment->attachments ?? []), ...$this->storeFiles($request, 'cours/devoirs')];
        $assignment->attachments = array_slice($files, -5);
        $assignment->lesson_id = $lesson->id;
        $assignment->save();
    }

    /** Pièces jointes envoyées, rangées sur le disque privé. @return list<array{path: string, name: string, size: int, mime: string}> */
    private function storeFiles(LessonRequest $request, string $folder): array
    {
        return array_map(fn ($file) => [
            'path' => $file->storeAs($folder, Str::random(40).'.'.$file->guessExtension(), 'local'),
            'name' => mb_substr(basename($file->getClientOriginalName()), 0, 150),
            'size' => (int) $file->getSize(),
            'mime' => (string) $file->getMimeType(),
        ], array_values($request->file('attachments', [])));
    }

    private function deleteFiles(CourseLesson $lesson, bool $onlyLessonFile = false): void
    {
        $disk = Storage::disk('local');
        if ($lesson->file_path) {
            $disk->delete($lesson->file_path);
            $lesson->forceFill(['file_path' => null, 'file_name' => null, 'file_mime' => null, 'file_size' => null]);
        }
        if (! $onlyLessonFile) {
            $disk->delete(array_column($lesson->attachments ?? [], 'path'));
        }
        if (! $onlyLessonFile && ($assignment = $lesson->assignment()->first())) {
            $disk->delete(array_column($assignment->attachments ?? [], 'path'));
        }
    }
}
