<?php

declare(strict_types=1);

namespace App\Modules\Cours\Services;

use App\Models\User;
use App\Modules\Cours\Enums\ShowAnswers;
use App\Modules\Cours\Models\CourseQuestion;
use App\Modules\Cours\Models\CourseQuiz;
use App\Modules\Cours\Models\QuizAttempt;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Déroulé et correction des quiz, entièrement côté serveur (QZ-02) : les bonnes réponses
 * ne sortent jamais avant la soumission ; le chronomètre est vérifié au serveur.
 */
class QuizService
{
    public function __construct(private readonly QuestionKinds $kinds) {}

    /** Délai de grâce (réseau) après la fin du temps imparti. */
    private const GRACE_SECONDS = 30;

    public function submittedCount(CourseQuiz $quiz, User $user): int
    {
        return QuizAttempt::query()->where('quiz_id', $quiz->id)->where('user_id', $user->id)->whereNotNull('submitted_at')->count();
    }

    public function attemptsLeft(CourseQuiz $quiz, User $user): ?int
    {
        return $quiz->max_attempts === null ? null : max(0, $quiz->max_attempts - $this->submittedCount($quiz, $user));
    }

    public function openAttempt(CourseQuiz $quiz, User $user): ?QuizAttempt
    {
        return QuizAttempt::query()->where('quiz_id', $quiz->id)->where('user_id', $user->id)->whereNull('submitted_at')->latest('id')->first();
    }

    public function hasPassed(CourseQuiz $quiz, User $user): bool
    {
        return QuizAttempt::query()->where('quiz_id', $quiz->id)->where('user_id', $user->id)->where('passed', true)->exists();
    }

    public function start(CourseQuiz $quiz, User $user): QuizAttempt
    {
        if ($open = $this->openAttempt($quiz, $user)) {
            return $open;
        }
        if ($this->attemptsLeft($quiz, $user) === 0) {
            throw ValidationException::withMessages(['quiz' => 'Vous avez utilisé toutes vos tentatives pour ce quiz.']);
        }

        /** @var Collection<int, CourseQuestion> $questions */
        $questions = $quiz->questions()->get();
        if ($questions->isEmpty()) {
            throw ValidationException::withMessages(['quiz' => 'Ce quiz ne contient encore aucune question.']);
        }
        // Tirage d'abord (au hasard), puis présentation dans l'ordre choisi.
        if ($quiz->draw_count) {
            $drawn = $questions->shuffle()->take($quiz->draw_count)->pluck('id')->all();
            $questions = $questions->whereIn('id', $drawn)->values();
        }
        $questions = match ($quiz->question_order) {
            'random' => $questions->shuffle(),
            'ascending' => $questions->sortBy('id'),
            'descending' => $questions->sortByDesc('id'),
            default => $questions,
        };

        return QuizAttempt::query()->create([
            'quiz_id' => $quiz->id,
            'user_id' => $user->id,
            'questions' => $questions->map(fn (CourseQuestion $q): array => ['id' => $q->id, 'order' => $this->kinds->order($q, $quiz->shuffle_answers)])->values()->all(),
            'started_at' => now(),
            'expires_at' => $quiz->time_limit_minutes ? now()->addMinutes($quiz->time_limit_minutes) : null,
        ]);
    }

    /** @return Collection<int, CourseQuestion> questions de la tentative, dans l'ordre tiré */
    private function questionsOf(QuizAttempt $attempt): Collection
    {
        $ids = array_column($attempt->questions, 'id');
        $byId = CourseQuestion::query()->whereIn('id', $ids)->get()->keyBy('id');

        return collect($ids)->map(fn ($id) => $byId->get($id))->filter()->values();
    }

    /**
     * Questions à afficher pendant la tentative : énoncé, points, réponses proposées. Jamais `correct`.
     *
     * @return list<array<string, mixed>>
     */
    public function publicQuestions(QuizAttempt $attempt): array
    {
        $orders = collect($attempt->questions)->keyBy('id');

        return $this->questionsOf($attempt)->map(fn (CourseQuestion $q): array => [
            'ulid' => $q->ulid,
            'type' => $q->type->value,
            'type_label' => $q->type->label(),
            'prompt' => $q->prompt,
            'points' => $q->points,
            ...$this->kinds->publicData($q, $orders->get($q->id)['order'] ?? []),
        ])->all();
    }

    /** @param array<string, mixed> $answers réponses indexées par ULID de question */
    public function submit(QuizAttempt $attempt, array $answers): QuizAttempt
    {
        if (! $attempt->isOpen()) {
            return $attempt;
        }

        // Soumission hors délai : les réponses ne sont pas prises en compte.
        $late = $attempt->expires_at !== null && now()->greaterThan($attempt->expires_at->copy()->addSeconds(self::GRACE_SECONDS));
        if ($late) {
            $answers = [];
        }

        $score = 0;
        $max = 0;
        $pending = false;
        $kept = [];
        foreach ($this->questionsOf($attempt) as $q) {
            $max += $q->points;
            $given = $this->kinds->clean($q->type, $answers[$q->ulid] ?? null);
            $kept[$q->ulid] = $given;
            if ($q->type->isManual()) {
                // Une copie rendue attend la note du formateur ; une question laissée vide vaut zéro.
                $pending = $pending || trim((string) $given) !== '';
            } elseif ($this->kinds->isCorrect($q, $given)) {
                $score += $q->points;
            }
        }

        $attempt->forceFill(['answers' => $kept, 'max_score' => $max, 'submitted_at' => now()]);

        return $this->grade($attempt, $score, $pending);
    }

    /** @param array<string, array{points: int, comment?: ?string}> $marks notes du formateur, par question rédigée */
    public function review(QuizAttempt $attempt, array $marks): QuizAttempt
    {
        $score = 0;
        $review = [];
        foreach ($this->questionsOf($attempt) as $q) {
            if ($q->type->isManual()) {
                $points = min($q->points, max(0, (int) ($marks[$q->ulid]['points'] ?? 0)));
                $review[$q->ulid] = ['points' => $points, 'comment' => $marks[$q->ulid]['comment'] ?? null];
                $score += $points;
            } elseif ($this->kinds->isCorrect($q, ($attempt->answers ?? [])[$q->ulid] ?? null)) {
                $score += $q->points;
            }
        }
        $attempt->forceFill(['review' => $review]);

        return $this->grade($attempt, $score, false);
    }

    /** @return list<array<string, mixed>> questions rédigées d'une tentative à corriger */
    public function toReview(QuizAttempt $attempt): array
    {
        return $this->questionsOf($attempt)->filter(fn (CourseQuestion $q) => $q->type->isManual())->map(fn (CourseQuestion $q) => [
            'ulid' => $q->ulid,
            'prompt' => $q->prompt,
            'points' => $q->points,
            'answer' => (string) (($attempt->answers ?? [])[$q->ulid] ?? ''),
            'guide' => $q->explanation,
        ])->values()->all();
    }

    private function grade(QuizAttempt $attempt, int $score, bool $pending): QuizAttempt
    {
        $quiz = $attempt->quiz()->firstOrFail();
        $percent = $attempt->max_score > 0 ? (int) round(100 * $score / $attempt->max_score) : 0;
        $attempt->forceFill([
            'score' => $score,
            'percent' => $pending ? null : $percent,
            'passed' => $pending ? null : $percent >= $quiz->pass_percent,
        ])->save();

        return $attempt;
    }

    public function isCorrect(CourseQuestion $q, mixed $given): bool
    {
        return $this->kinds->isCorrect($q, $given);
    }

    public function showsCorrection(QuizAttempt $attempt): bool
    {
        $mode = $attempt->quiz()->firstOrFail()->show_answers;

        return match ($mode) {
            ShowAnswers::Never => false,
            ShowAnswers::AfterSubmit => true,
            ShowAnswers::AfterPass => (bool) $attempt->passed,
        };
    }

    /**
     * Résultat d'une tentative soumise ; la correction détaillée seulement si le réglage l'autorise.
     *
     * @return array<string, mixed>
     */
    public function result(QuizAttempt $attempt): array
    {
        $result = [
            'ulid' => $attempt->ulid,
            'score' => $attempt->score,
            'max_score' => $attempt->max_score,
            'percent' => $attempt->percent,
            'passed' => $attempt->passed,
            'submitted_at' => $attempt->submitted_at?->toIso8601String(),
            'correction' => null,
        ];
        if ($attempt->isOpen() || ! $this->showsCorrection($attempt)) {
            return $result;
        }

        $answers = $attempt->answers ?? [];
        $review = $attempt->review ?? [];
        $result['correction'] = $this->questionsOf($attempt)->map(function (CourseQuestion $q) use ($answers, $review): array {
            $given = $answers[$q->ulid] ?? null;
            $mark = $review[$q->ulid] ?? null;
            $correct = $q->type->isManual()
                ? ($mark === null ? (trim((string) $given) === '' ? false : null) : $mark['points'] >= $q->points)
                : $this->kinds->isCorrect($q, $given);

            return [
                'prompt' => $q->prompt,
                'correct' => $correct,
                'given' => $this->kinds->describe($q, $given),
                'expected' => $this->kinds->expected($q),
                'explanation' => $q->type->isManual() ? ($mark['comment'] ?? null) : $q->explanation,
                'mark' => $mark === null ? null : $mark['points'].' / '.$q->points,
            ];
        })->all();

        return $result;
    }
}
