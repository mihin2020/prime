<?php

declare(strict_types=1);

namespace App\Modules\Cours\Http\Controllers\Apprenant;

use App\Modules\Cours\Enums\LessonType;
use App\Modules\Cours\Enums\SubmissionStatus;
use App\Modules\Cours\Models\Course;
use App\Modules\Cours\Models\CourseEnrollment;
use App\Modules\Cours\Models\CourseLesson;
use App\Modules\Cours\Models\QuizAttempt;
use App\Modules\Cours\Models\Submission;
use App\Modules\Cours\Services\CourseAccess;
use App\Modules\Cours\Services\ProgressService;
use App\Modules\Cours\Services\QuizService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** Quiz (§9.1) et devoirs (§9.2) côté apprenant. */
class LearnerAssessmentController
{
    /** Types réellement acceptés pour un rendu de devoir (vérifiés sur le contenu du fichier). */
    public const SUBMISSION_MIMES = 'pdf,docx,jpg,jpeg,png';

    public function __construct(
        private readonly CourseAccess $access,
        private readonly QuizService $quizzes,
        private readonly ProgressService $progress,
    ) {}

    /** Page « Quiz et devoirs » : tentatives et remises de l'apprenant (QZ-04). */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $attempts = QuizAttempt::query()->where('user_id', $user->id)->whereNotNull('submitted_at')
            ->with('quiz.lesson.course')->latest('submitted_at')->limit(50)->get();
        $submissions = Submission::query()->where('user_id', $user->id)
            ->with('assignment.lesson.course')->latest('submitted_at')->limit(50)->get();

        return Inertia::render('Apprenant/Cours/QuizDevoirs', [
            'attempts' => $attempts->map(fn (QuizAttempt $a) => [
                'ulid' => $a->ulid,
                'lesson' => $a->quiz->lesson->title,
                'course' => $a->quiz->lesson->course->title,
                'percent' => $a->percent,
                'passed' => $a->passed,
                'submitted_at' => $a->submitted_at?->toIso8601String(),
                'url' => route('apprenant.courses.learn', [$a->quiz->lesson->course, $a->quiz->lesson]),
            ])->values(),
            'submissions' => $submissions->map(fn (Submission $s) => [
                'ulid' => $s->ulid,
                'lesson' => $s->assignment->lesson->title,
                'course' => $s->assignment->lesson->course->title,
                'status_label' => $s->status->label(),
                'status_tone' => $s->status->tone(),
                'score' => $s->score,
                'passed' => $s->passed,
                'grading' => $s->assignment->grading->value,
                'submitted_at' => $s->submitted_at->toIso8601String(),
                'url' => route('apprenant.courses.learn', [$s->assignment->lesson->course, $s->assignment->lesson]),
            ])->values(),
        ]);
    }

    public function startQuiz(Request $request, Course $course, CourseLesson $lesson): RedirectResponse
    {
        $enrollment = $this->enrollmentOrFail($request, $course, $lesson);
        $quiz = $lesson->quiz()->first();
        abort_if($lesson->type !== LessonType::Quiz || $quiz === null || $enrollment === null, 404);

        $this->quizzes->start($quiz, $request->user());

        return redirect()->route('apprenant.courses.learn', [$course, $lesson]);
    }

    public function submitQuiz(Request $request, QuizAttempt $attempt): RedirectResponse
    {
        abort_unless($attempt->user_id === $request->user()->id, 403);
        $data = $request->validate([
            'answers' => ['nullable', 'array', 'max:200'],
            'answers.*' => ['nullable'],
        ]);
        $quiz = $attempt->quiz()->with('lesson.course')->firstOrFail();
        $lesson = $quiz->lesson;
        $enrollment = $this->enrollmentOrFail($request, $lesson->course, $lesson);

        // Chaque réponse est remise en forme selon le type de sa question (QuestionKinds::clean).
        $answers = $data['answers'] ?? [];

        $attempt = $this->quizzes->submit($attempt, $answers);
        if ($attempt->passed && $enrollment !== null) {
            $this->progress->markComplete($enrollment, $lesson);
        }

        $back = redirect()->route('apprenant.courses.learn', [$lesson->course, $lesson]);
        if ($attempt->passed === null) {
            return $back->with('success', 'Quiz envoyé : votre formateur doit corriger les réponses rédigées.');
        }

        return $back
            ->with($attempt->passed ? 'success' : 'error', $attempt->passed ? "Quiz réussi : {$attempt->percent} %." : "Quiz non réussi : {$attempt->percent} % (note de passage {$quiz->pass_percent} %).");
    }

    public function submitAssignment(Request $request, Course $course, CourseLesson $lesson): RedirectResponse
    {
        $enrollment = $this->enrollmentOrFail($request, $course, $lesson);
        $assignment = $lesson->assignment()->first();
        abort_if($lesson->type !== LessonType::Assignment || $assignment === null || $enrollment === null, 404);

        // Type réel vérifié sur le contenu (règle « mimes » : MIME détecté par analyse du fichier, SEC-FILE-01).
        $data = $request->validate([
            'content' => [$assignment->allow_text ? 'nullable' : 'prohibited', 'string', 'max:20000'],
            'files' => ['nullable', 'array', 'max:'.$assignment->max_files],
            'files.*' => ['file', 'max:10240', 'mimes:'.self::SUBMISSION_MIMES, 'extensions:'.self::SUBMISSION_MIMES],
        ], [
            'files.*.mimes' => 'Format refusé : seuls les fichiers PDF, DOCX, JPG et PNG sont acceptés.',
            'files.*.extensions' => 'Format refusé : seuls les fichiers PDF, DOCX, JPG et PNG sont acceptés.',
            'files.*.max' => 'Chaque fichier doit peser 10 Mo au maximum.',
        ]);
        $files = $request->file('files', []);
        if (trim((string) ($data['content'] ?? '')) === '' && $files === []) {
            return back()->withErrors(['content' => 'Saisissez une réponse ou joignez au moins un fichier.']);
        }

        $submission = Submission::query()->where('assignment_id', $assignment->id)->where('user_id', $request->user()->id)->first();
        if ($submission !== null && $submission->status === SubmissionStatus::Graded) {
            return back()->with('error', 'Ce devoir est déjà corrigé.');
        }

        $stored = [];
        foreach ($files as $file) {
            $ext = $file->guessExtension() === 'jpeg' ? 'jpg' : (string) $file->guessExtension();
            $stored[] = [
                'path' => $file->storeAs('cours/remises/'.$assignment->ulid, Str::random(40).'.'.$ext, 'local'),
                'name' => mb_substr(basename($file->getClientOriginalName()), 0, 150),
                'size' => (int) $file->getSize(),
                'mime' => (string) $file->getMimeType(),
            ];
        }

        DB::transaction(function () use ($submission, $assignment, $request, $data, $stored): void {
            $submission ??= new Submission(['assignment_id' => $assignment->id, 'user_id' => $request->user()->id]);
            $old = $submission->exists ? ($submission->files ?? []) : [];
            $submission->forceFill([
                'content' => $data['content'] ?? null,
                'files' => $stored !== [] ? $stored : $old,
                'status' => SubmissionStatus::Submitted,
                'attempt' => $submission->exists ? $submission->attempt + 1 : 1,
                'is_late' => $assignment->due_at !== null && now()->greaterThan($assignment->due_at),
                'submitted_at' => now(),
                'score' => null,
                'passed' => null,
            ])->save();
            if ($stored !== []) {
                Storage::disk('local')->delete(array_column($old, 'path'));
            }
        });

        return back()->with('success', 'Devoir remis. Vous serez notifié de la correction.');
    }

    private function enrollmentOrFail(Request $request, Course $course, CourseLesson $lesson): ?CourseEnrollment
    {
        abort_if($lesson->course_id !== $course->id, 404);
        $enrollment = $this->access->enrollmentFor($request->user(), $course);
        abort_if($enrollment === null, 403, 'Inscrivez-vous à ce cours pour accéder à cette leçon.');
        abort_if($this->access->lessonState($lesson, $enrollment, false) !== 'open', 403);

        return $enrollment;
    }
}
