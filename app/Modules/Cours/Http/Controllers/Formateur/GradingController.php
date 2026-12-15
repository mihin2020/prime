<?php

declare(strict_types=1);

namespace App\Modules\Cours\Http\Controllers\Formateur;

use App\Modules\Cours\Enums\GradingMode;
use App\Modules\Cours\Enums\SubmissionStatus;
use App\Modules\Cours\Models\Course;
use App\Modules\Cours\Models\CourseAssignment;
use App\Modules\Cours\Models\CourseEnrollment;
use App\Modules\Cours\Models\CourseLesson;
use App\Modules\Cours\Models\QuizAttempt;
use App\Modules\Cours\Models\Submission;
use App\Modules\Cours\Services\CourseAccess;
use App\Modules\Cours\Services\ProgressService;
use App\Modules\Cours\Services\QuizService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Devoirs à corriger (CDC §9.2, ASG-04, maquette FormateurCorrections). */
class GradingController
{
    use AuthorizesCourse;

    public function index(Request $request): Response
    {
        $user = $request->user();
        $courseIds = $user->isStaff() && $user->can('lms.course.view')
            ? Course::query()->pluck('id')
            : Course::query()->taughtBy($user)->pluck('id');

        $assignments = CourseAssignment::query()->whereIn('course_id', $courseIds)
            ->with(['lesson', 'course'])->withCount('submissions')->get();
        $current = $assignments->firstWhere('ulid', (string) $request->query('devoir')) ?? $assignments->first();
        $tab = in_array($request->query('statut'), ['a-corriger', 'corriges'], true) ? (string) $request->query('statut') : 'a-corriger';

        $submissions = $current
            ? Submission::query()->where('assignment_id', $current->id)->with('user')->orderByDesc('submitted_at')->get()
            : collect();
        $pending = $submissions->where('status', SubmissionStatus::Submitted);
        $done = $submissions->where('status', '!=', SubmissionStatus::Submitted);
        $list = $tab === 'corriges' ? $done : $pending;
        $selected = $submissions->firstWhere('ulid', (string) $request->query('copie')) ?? $list->first();

        $attempts = QuizAttempt::query()->whereNotNull('submitted_at')->whereNull('passed')
            ->whereHas('quiz', fn ($q) => $q->whereIn('course_id', $courseIds))
            ->with(['quiz.lesson.course', 'user'])->orderBy('submitted_at')->limit(50)->get();

        return Inertia::render('Formateur/Cours/Corrections', [
            'space' => $this->space($user),
            'quizAttempts' => $attempts->map(fn (QuizAttempt $a) => [
                'ulid' => $a->ulid,
                'student' => $a->user->name,
                'lesson' => $a->quiz->lesson->title,
                'course' => $a->quiz->lesson->course->title,
                'submitted_at' => $a->submitted_at?->toIso8601String(),
                'questions' => app(QuizService::class)->toReview($a),
            ])->values(),
            'tab' => $tab,
            'assignments' => $assignments->map(fn (CourseAssignment $a) => [
                'ulid' => $a->ulid, 'label' => $a->lesson->title.' · '.$a->course->title, 'count' => (int) $a->getAttribute('submissions_count'),
            ])->values(),
            'current' => $current ? [
                'ulid' => $current->ulid,
                'title' => $current->lesson->title,
                'course' => $current->course->title,
                'grading' => $current->grading->value,
                'pass_score' => $current->pass_score,
                'due_at' => $current->due_at?->toIso8601String(),
                'not_submitted' => max(0, CourseEnrollment::query()->where('course_id', $current->course_id)->where('status', 'active')->count() - $submissions->count()),
            ] : null,
            'counts' => ['a-corriger' => $pending->count(), 'corriges' => $done->count()],
            'submissions' => $list->map(fn (Submission $s) => [
                'ulid' => $s->ulid,
                'student' => $s->user->name,
                'initials' => $s->user->initials(),
                'submitted_at' => $s->submitted_at->toIso8601String(),
                'status_label' => $s->is_late && $s->status === SubmissionStatus::Submitted ? 'En retard' : $s->status->label(),
                'status_tone' => $s->is_late && $s->status === SubmissionStatus::Submitted ? 'c-warn' : $s->status->tone(),
                'attempt' => $s->attempt,
            ])->values(),
            'selected' => $selected ? [
                'ulid' => $selected->ulid,
                'student' => $selected->user->name,
                'content' => $selected->content,
                'files' => collect($selected->files ?? [])->map(fn ($f, $i) => [
                    'name' => $f['name'], 'size' => $f['size'],
                    'url' => URL::temporarySignedRoute('cours.submissions.file', now()->addMinutes(30), [$selected, $i]),
                ])->values(),
                'submitted_at' => $selected->submitted_at->toIso8601String(),
                'attempt' => $selected->attempt,
                'status' => $selected->status->value,
                'score' => $selected->score,
                'passed' => $selected->passed,
                'feedback' => $selected->feedback,
            ] : null,
        ]);
    }

    public function grade(Request $request, Submission $submission, ProgressService $progress): RedirectResponse
    {
        $assignment = $submission->assignment()->with('course')->firstOrFail();
        $this->authorizeCourse($request->user(), $assignment->course);

        $data = $request->validate([
            'action' => ['required', 'in:grade,resubmit'],
            'score' => ['nullable', 'required_if:action,grade', 'integer', 'min:0', 'max:20'],
            'passed' => ['nullable', 'boolean'],
            'feedback' => ['nullable', 'string', 'max:5000'],
        ]);

        if ($data['action'] === 'resubmit') {
            $submission->forceFill(['status' => SubmissionStatus::Resubmit, 'feedback' => $data['feedback'] ?? null, 'graded_by' => $request->user()->id, 'graded_at' => now(), 'passed' => null, 'score' => null])->save();

            return back()->with('success', 'Nouvelle remise demandée à l’apprenant.');
        }

        $passed = $assignment->grading === GradingMode::PassFail
            ? (bool) ($data['passed'] ?? false)
            : (int) $data['score'] >= $assignment->pass_score;
        $submission->forceFill([
            'status' => SubmissionStatus::Graded,
            'score' => $assignment->grading === GradingMode::Score ? (int) $data['score'] : null,
            'passed' => $passed,
            'feedback' => $data['feedback'] ?? null,
            'graded_by' => $request->user()->id,
            'graded_at' => now(),
        ])->save();

        if ($passed) {
            $enrollment = CourseEnrollment::query()->where('course_id', $assignment->course_id)->where('user_id', $submission->user_id)->first();
            if ($enrollment !== null) {
                $progress->markComplete($enrollment, CourseLesson::query()->findOrFail($assignment->lesson_id));
            }
        }

        return back()->with('success', 'Note publiée.');
    }

    /** Note des réponses rédigées d'un quiz. */
    public function reviewQuiz(Request $request, QuizAttempt $attempt, QuizService $quizzes, ProgressService $progress): RedirectResponse
    {
        $quiz = $attempt->quiz()->with('lesson.course')->firstOrFail();
        $this->authorizeCourse($request->user(), $quiz->lesson->course);
        abort_if($attempt->submitted_at === null, 404);
        $data = $request->validate([
            'marks' => ['required', 'array'],
            'marks.*.points' => ['required', 'integer', 'min:0', 'max:20'],
            'marks.*.comment' => ['nullable', 'string', 'max:2000'],
        ], [], ['marks.*.points' => 'points']);

        $attempt = $quizzes->review($attempt, $data['marks']);
        if ($attempt->passed) {
            $enrollment = CourseEnrollment::query()->where('course_id', $quiz->course_id)->where('user_id', $attempt->user_id)->first();
            if ($enrollment !== null) {
                $progress->markComplete($enrollment, $quiz->lesson);
            }
        }

        return back()->with('success', "Quiz corrigé : {$attempt->percent} %.");
    }

    /** Fichier d'une remise : auteur, formateurs du cours, équipe (URL signée + contrôle). */
    public function file(Request $request, Submission $submission, int $index, CourseAccess $access): BinaryFileResponse
    {
        $assignment = $submission->assignment()->with('course')->firstOrFail();
        $user = $request->user();
        abort_unless($submission->user_id === $user->id || $access->isStaffViewer($user, $assignment->course), 403);

        $file = $submission->files[$index] ?? null;
        abort_if($file === null || ! Storage::disk('local')->exists($file['path']), 404);

        $response = response()->file(Storage::disk('local')->path($file['path']), [
            'Content-Type' => $file['mime'], 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ]);
        $response->setContentDisposition('attachment', $file['name'], 'fichier');

        return $response;
    }
}
