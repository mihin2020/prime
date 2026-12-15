<?php

declare(strict_types=1);

namespace App\Modules\Cours\Http\Controllers\Apprenant;

use App\Models\User;
use App\Modules\Cours\Enums\EnrollmentStatus;
use App\Modules\Cours\Enums\LessonType;
use App\Modules\Cours\Enums\VideoSource;
use App\Modules\Cours\Models\Course;
use App\Modules\Cours\Models\CourseEnrollment;
use App\Modules\Cours\Models\CourseLesson;
use App\Modules\Cours\Models\LessonNote;
use App\Modules\Cours\Models\QuizAttempt;
use App\Modules\Cours\Models\Submission;
use App\Modules\Cours\Services\CourseAccess;
use App\Modules\Cours\Services\CoursePresenter;
use App\Modules\Cours\Services\LessonMeetings;
use App\Modules\Cours\Services\ProgressService;
use App\Modules\Cours\Services\QuizService;
use App\Modules\Cours\Services\VideoEmbed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Mes cours et lecteur de cours (CDC §8.7) : contrôle d'accès serveur pour chaque leçon et chaque fichier. */
class LearnController
{
    public function __construct(
        private readonly CourseAccess $access,
        private readonly CoursePresenter $presenter,
        private readonly ProgressService $progress,
        private readonly QuizService $quizzes,
        private readonly LessonMeetings $meetings,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $tab = in_array($request->query('onglet'), ['en-cours', 'terminees', 'souhaits'], true) ? (string) $request->query('onglet') : 'en-cours';

        $enrollments = CourseEnrollment::query()->where('user_id', $user->id)
            ->with(['course' => fn ($q) => $q->withTrashed()->withCount('lessons')])->latest('enrolled_at')->get()
            ->filter(fn (CourseEnrollment $e) => $e->course !== null && ! $e->course->trashed());

        $row = fn (CourseEnrollment $e) => [
            'ulid' => $e->course->ulid,
            'title' => $e->course->title,
            'slug' => $e->course->slug,
            'progress' => $e->progress_percent,
            'lessons_count' => (int) $e->course->getAttribute('lessons_count'),
            'completed' => $e->completed_at !== null,
            'completed_at' => $e->completed_at?->toIso8601String(),
            'expires_at' => $e->expires_at?->toIso8601String(),
            'usable' => $e->isUsable(),
            'status' => $e->status->value,
            'source_label' => $e->source->label(),
            'source_tone' => $e->source->tone(),
            'enrolled_at' => $e->enrolled_at->toIso8601String(),
            'learn_url' => route('apprenant.courses.learn', $e->course),
        ];

        $wishlistIds = DB::table('course_wishlists')->where('user_id', $user->id)->pluck('course_id');
        $wishlist = CoursePresenter::withStats(Course::query()->whereIn('id', $wishlistIds)->published()->with('category'))->get();

        $active = $enrollments->filter(fn (CourseEnrollment $e) => $e->status === EnrollmentStatus::Active);

        return Inertia::render('Apprenant/Cours/Index', [
            'tab' => $tab,
            'counts' => [
                'en-cours' => $active->whereNull('completed_at')->count(),
                'terminees' => $active->whereNotNull('completed_at')->count(),
                'souhaits' => $wishlist->count(),
            ],
            'items' => match ($tab) {
                'terminees' => $active->whereNotNull('completed_at')->map($row)->values(),
                'souhaits' => [],
                default => $active->whereNull('completed_at')->map($row)->values(),
            },
            'wishlist' => $tab === 'souhaits' ? $wishlist->map(fn (Course $c) => $this->presenter->card($c))->values() : [],
            'history' => $enrollments->map($row)->values(),
        ]);
    }

    public function learn(Request $request, Course $course, ?CourseLesson $lesson = null): Response
    {
        $user = $request->user();
        $staff = $this->access->isStaffViewer($user, $course);
        abort_unless($course->isPublished() || $staff, 404);
        abort_if($lesson !== null && $lesson->course_id !== $course->id, 404);

        $enrollment = $staff ? null : $this->access->enrollmentFor($user, $course);
        if (! $staff && $enrollment === null && ! ($lesson?->is_preview)) {
            abort(403, 'Inscrivez-vous à ce cours pour accéder à cette leçon.');
        }

        $completed = $enrollment ? $this->progress->completedIds($enrollment) : [];
        $ordered = $this->orderedLessons($course);
        $lesson ??= ($enrollment?->last_lesson_id ? $ordered->firstWhere('id', $enrollment->last_lesson_id) : null)
            ?? $ordered->first(fn (CourseLesson $l) => ! in_array($l->id, $completed, true))
            ?? $ordered->first();
        abort_if($lesson === null, 404, 'Ce cours ne contient encore aucune leçon.');
        $lesson->setRelation('course', $course);

        $this->ensureOpen($lesson, $enrollment, $staff);
        if ($enrollment && $enrollment->last_lesson_id !== $lesson->id) {
            $enrollment->forceFill(['last_lesson_id' => $lesson->id])->save();
        }

        return $this->render($course, $lesson, $user, $enrollment, $staff, false, $completed);
    }

    /** Aperçu public d'une leçon gratuite, sans compte (LMS-CUR-05). */
    public function preview(Request $request, Course $course, CourseLesson $lesson): Response
    {
        abort_unless($course->isPublished() && $lesson->is_preview, 404);

        return $this->render($course, $lesson, $request->user(), null, false, true, []);
    }

    public function complete(Request $request, Course $course, CourseLesson $lesson): RedirectResponse
    {
        $enrollment = $this->access->enrollmentFor($request->user(), $course);
        abort_if($enrollment === null, 403);
        $this->ensureOpen($lesson, $enrollment, false);
        if ($lesson->type->completesAutomatically()) {
            return back()->with('error', 'Cette leçon est validée automatiquement (quiz réussi ou devoir validé).');
        }

        if ($lesson->type === LessonType::Live && $lesson->liveState() !== 'ended') {
            return back()->with('error', 'Cette séance en direct n’est pas terminée : rejoignez-la pendant qu’elle a lieu, ou revoyez le replay ensuite.');
        }
        if ($lesson->type === LessonType::Live && $this->meetings->isTracked($lesson) && $lesson->video_url === null && $lesson->live_recording_url === null) {
            return back()->with('error', 'La présence à cette séance est relevée automatiquement. Le replay n’est pas encore disponible.');
        }

        $this->progress->markComplete($enrollment, $lesson);
        $next = $this->neighbours($course, $lesson)['next'];

        return $next
            ? redirect()->route('apprenant.courses.learn', [$course, $next])->with('success', 'Leçon terminée.')
            : back()->with('success', 'Leçon terminée.');
    }

    /** Rejoindre une séance en direct : la présence est enregistrée (leçon terminée), puis redirection vers la visioconférence. */
    public function join(Request $request, Course $course, CourseLesson $lesson): RedirectResponse
    {
        abort_unless($lesson->type === LessonType::Live && $lesson->external_url !== null, 404);
        $user = $request->user();
        $staff = $user->isStaff() || $course->instructors()->whereKey($user->id)->exists();
        $enrollment = $this->access->enrollmentFor($user, $course);
        abort_if($enrollment === null && ! $staff, 403);
        if ($enrollment !== null) {
            $this->ensureOpen($lesson, $enrollment, false);
        }
        if (! $staff && $lesson->liveState() !== 'open') {
            return back()->with('error', $lesson->liveState() === 'upcoming'
                ? 'Le lien de la séance s’ouvre 15 minutes avant le début.'
                : 'Cette séance est terminée.');
        }
        if ($enrollment !== null && $lesson->liveState() === 'open' && ! $this->meetings->isTracked($lesson)) {
            $this->progress->markComplete($enrollment, $lesson);
        }

        return redirect()->away($lesson->external_url);
    }

    public function note(Request $request, Course $course, CourseLesson $lesson): RedirectResponse
    {
        $data = $request->validate(['body' => ['nullable', 'string', 'max:5000']]);
        abort_unless($this->access->canOpenLesson($request->user(), $lesson), 403);

        $where = ['user_id' => $request->user()->id, 'lesson_id' => $lesson->id];
        if (trim((string) ($data['body'] ?? '')) === '') {
            LessonNote::query()->where($where)->delete();
        } else {
            LessonNote::query()->updateOrCreate($where, ['body' => $data['body']]);
        }

        return back()->with('success', 'Note enregistrée.');
    }

    /**
     * Fichier privé d'une leçon (vidéo MP4 en lecture continue avec requêtes partielles, document,
     * pièce jointe d'un devoir) : URL signée à durée limitée + contrôle d'accès (SEC-FILE-03).
     */
    public function file(Request $request, Course $course, CourseLesson $lesson): BinaryFileResponse
    {
        abort_unless($this->access->canOpenLesson($request->user(), $lesson), 403);

        $piece = $request->query('piece');
        if ($piece !== null) {
            $files = $lesson->type === LessonType::Assignment ? $lesson->assignment()->first()?->attachments : $lesson->attachments;
            $file = $files[(int) $piece] ?? null;
            abort_if($file === null, 404);
            [$path, $name, $mime] = [$file['path'], $file['name'], $file['mime']];
        } else {
            abort_if($lesson->file_path === null, 404);
            [$path, $name, $mime] = [$lesson->file_path, (string) $lesson->file_name, (string) $lesson->file_mime];
        }
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        $inline = $lesson->type === LessonType::Video || $mime === 'application/pdf';
        $response = response()->file($disk->path($path), [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
        $response->setContentDisposition($inline ? 'inline' : 'attachment', $name, 'fichier');

        return $response;
    }

    // ---- Construction de la page du lecteur ---------------------------------

    /** @return Collection<int, CourseLesson> */
    private function orderedLessons(Course $course): Collection
    {
        $course->loadMissing('chapters.lessons');

        return $course->chapters->flatMap(fn ($c) => $c->lessons)->values();
    }

    /** @return array{prev: ?string, next: ?string} */
    private function neighbours(Course $course, CourseLesson $lesson): array
    {
        $ordered = $this->orderedLessons($course);
        $i = $ordered->search(fn (CourseLesson $l) => $l->id === $lesson->id);

        return [
            'prev' => $i !== false && $i > 0 ? $ordered[$i - 1]->ulid : null,
            'next' => $i !== false && $i < $ordered->count() - 1 ? $ordered[$i + 1]->ulid : null,
        ];
    }

    private function ensureOpen(CourseLesson $lesson, ?CourseEnrollment $enrollment, bool $staff): void
    {
        $state = $this->access->lessonState($lesson, $enrollment, $staff);
        if ($state === 'drip') {
            abort(403, 'Cette leçon sera disponible le '.$this->access->availableAt($lesson, $enrollment)?->translatedFormat('j F Y').'.');
        }
        abort_if($state === 'sequence', 403, 'Terminez d’abord les leçons précédentes : ce cours se suit dans l’ordre.');
        abort_if($state !== 'open', 403, 'Inscrivez-vous à ce cours pour accéder à cette leçon.');
    }

    /** @param list<int> $completed */
    private function render(Course $course, CourseLesson $lesson, ?User $user, ?CourseEnrollment $enrollment, bool $staff, bool $preview, array $completed): Response
    {
        $course->loadMissing('instructors');
        $signed = fn (array $query = []) => URL::temporarySignedRoute('apprenant.courses.lessons.file', now()->addMinutes(30), [$course, $lesson, ...$query]);
        $canFiles = $user !== null;

        $data = [
            'ulid' => $lesson->ulid,
            'title' => $lesson->title,
            'type' => $lesson->type->value,
            'type_label' => $lesson->type->label(),
            'summary' => $lesson->summary,
            'duration' => CoursePresenter::duration($lesson->duration_minutes),
            'completed' => in_array($lesson->id, $completed, true),
            'auto_complete' => $lesson->type->completesAutomatically(),
            'content' => $lesson->content,
            'attachments' => collect($lesson->attachments ?? [])->map(fn ($f, $i) => [
                'name' => $f['name'], 'size' => $f['size'], 'url' => $canFiles ? $signed(['piece' => $i]) : null,
            ])->values(),
            'video_embed' => $lesson->type === LessonType::Video && $lesson->video_source !== VideoSource::File ? VideoEmbed::embedUrl($lesson->video_url) : null,
            'video_file_url' => $lesson->type === LessonType::Video && $lesson->video_source === VideoSource::File && $lesson->file_path && $canFiles ? $signed() : null,
            'document' => $lesson->type === LessonType::Document && $lesson->file_path ? [
                'name' => $lesson->file_name, 'size' => $lesson->file_size, 'url' => $canFiles ? $signed() : null,
            ] : null,
            // Le lien d'une séance en direct ne part jamais au navigateur : on passe par la route « rejoindre ».
            'external_url' => $lesson->type === LessonType::Link ? $lesson->external_url : null,
            'live_starts_at' => $lesson->live_starts_at?->toIso8601String(),
            'live' => $lesson->type === LessonType::Live && $lesson->live_starts_at ? [
                'state' => $lesson->liveState(),
                'starts_at' => $lesson->live_starts_at->toIso8601String(),
                'ends_at' => $lesson->liveEndsAt()?->toIso8601String(),
                'can_join' => ! $preview && $lesson->external_url !== null && ($staff || ($enrollment !== null && $lesson->liveState() === 'open')),
                'join_url' => route('apprenant.courses.lessons.join', [$course, $lesson]),
                'replay_embed' => $lesson->liveState() === 'ended' ? VideoEmbed::embedUrl($lesson->video_url) : null,
                'recording_url' => $lesson->liveState() === 'ended' && ! $preview ? $lesson->live_recording_url : null,
                // Réunion suivie (Zoom, Google Meet) : la présence est relevée automatiquement.
                'tracked' => $tracked = $this->meetings->isTracked($lesson),
                'threshold' => $tracked ? $this->meetings->threshold() : null,
                'can_catch_up' => $lesson->video_url !== null || $lesson->live_recording_url !== null || ! $tracked,
            ] : null,
            'quiz' => null,
            'assignment' => null,
        ];

        if ($lesson->type === LessonType::Quiz && $user && ! $preview && ($quiz = $lesson->quiz()->first())) {
            $open = $this->quizzes->openAttempt($quiz, $user);
            $last = QuizAttempt::query()->where('quiz_id', $quiz->id)->where('user_id', $user->id)->whereNotNull('submitted_at')->latest('id')->first();
            $data['quiz'] = [
                'instructions' => $quiz->instructions,
                'pass_percent' => $quiz->pass_percent,
                'layout' => $quiz->layout,
                'hide_previous' => $quiz->hide_previous,
                'hide_question_number' => $quiz->hide_question_number,
                'max_attempts' => $quiz->max_attempts,
                'attempts_used' => $this->quizzes->submittedCount($quiz, $user),
                'attempts_left' => $this->quizzes->attemptsLeft($quiz, $user),
                'time_limit_minutes' => $quiz->time_limit_minutes,
                'questions_count' => $quiz->draw_count ?: $quiz->questions()->count(),
                'passed' => $this->quizzes->hasPassed($quiz, $user),
                'open_attempt' => $open ? [
                    'ulid' => $open->ulid,
                    'expires_at' => $open->expires_at?->toIso8601String(),
                    'questions' => $this->quizzes->publicQuestions($open),
                ] : null,
                'last_result' => $last ? $this->quizzes->result($last) : null,
            ];
        }

        if ($lesson->type === LessonType::Assignment && ($assignment = $lesson->assignment()->first())) {
            $submission = $user ? Submission::query()->where('assignment_id', $assignment->id)->where('user_id', $user->id)->first() : null;
            $data['assignment'] = [
                'instructions' => $assignment->instructions,
                'due_at' => $assignment->due_at?->toIso8601String(),
                'grading' => $assignment->grading->value,
                'grading_label' => $assignment->grading->label(),
                'pass_score' => $assignment->pass_score,
                'allow_text' => $assignment->allow_text,
                'max_files' => $assignment->max_files,
                'attachments' => collect($assignment->attachments ?? [])->map(fn ($f, $i) => [
                    'name' => $f['name'], 'size' => $f['size'], 'url' => $canFiles ? $signed(['piece' => $i]) : null,
                ])->values(),
                'submission' => $submission ? [
                    'status' => $submission->status->value,
                    'status_label' => $submission->status->label(),
                    'status_tone' => $submission->status->tone(),
                    'content' => $submission->content,
                    'files' => collect($submission->files ?? [])->map(fn ($f, $i) => [
                        'name' => $f['name'], 'size' => $f['size'],
                        'url' => URL::temporarySignedRoute('cours.submissions.file', now()->addMinutes(30), [$submission, $i]),
                    ])->values(),
                    'submitted_at' => $submission->submitted_at->toIso8601String(),
                    'is_late' => $submission->is_late,
                    'score' => $submission->score,
                    'passed' => $submission->passed,
                    'feedback' => $submission->feedback,
                    'attempt' => $submission->attempt,
                ] : null,
                'can_submit' => ! $preview && $enrollment !== null && ($submission === null || $submission->status->value !== 'graded'),
            ];
        }

        $note = $user && ! $preview ? LessonNote::query()->where('user_id', $user->id)->where('lesson_id', $lesson->id)->value('body') : null;
        $chapter = $lesson->chapter()->first();

        return Inertia::render('Apprenant/Cours/Learn', [
            'course' => [
                'ulid' => $course->ulid,
                'slug' => $course->slug,
                'title' => $course->title,
                'progress' => $enrollment?->progress_percent ?? 0,
                'completed' => $enrollment?->completed_at !== null,
                'recognition' => $course->recognition->label(),
                'url' => route('cours.show', $course->slug),
            ],
            'curriculum' => $this->presenter->curriculum($course, $enrollment, $staff, $completed),
            'lesson' => $data,
            'chapterTitle' => $chapter?->title,
            'neighbours' => $this->neighbours($course, $lesson),
            'note' => $note,
            'mode' => $preview ? 'preview' : ($staff && $enrollment === null ? 'staff' : 'learner'),
            'enrolled' => $enrollment !== null,
        ]);
    }
}
