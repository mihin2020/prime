<?php

declare(strict_types=1);

namespace App\Modules\Cours\Http\Controllers\Formateur;

use App\Modules\Cours\Enums\QuestionType;
use App\Modules\Cours\Enums\ShowAnswers;
use App\Modules\Cours\Models\Course;
use App\Modules\Cours\Models\CourseLesson;
use App\Modules\Cours\Models\CourseQuestion;
use App\Modules\Cours\Models\CourseQuiz;
use App\Modules\Cours\Models\QuizAttempt;
use App\Modules\Cours\Services\QuestionKinds;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Quiz d'une leçon : réglages et banque de questions du cours (CDC §9.1, maquette FormateurQuiz). */
class QuizEditorController
{
    use AuthorizesCourse;

    public function edit(Request $request, Course $course, CourseLesson $lesson): Response
    {
        $this->authorizeCourse($request->user(), $course);
        $quiz = $lesson->quiz()->with('questions')->first();
        abort_if($quiz === null, 404);
        $selected = $quiz->questions->pluck('ulid')->all();

        $attempts = QuizAttempt::query()->where('quiz_id', $quiz->id)->whereNotNull('submitted_at');

        return Inertia::render('Formateur/Cours/Quiz', [
            'space' => $this->space($request->user()),
            'course' => ['ulid' => $course->ulid, 'title' => $course->title],
            'lesson' => ['ulid' => $lesson->ulid, 'title' => $lesson->title],
            'quiz' => [
                'ulid' => $quiz->ulid,
                'instructions' => $quiz->instructions,
                'pass_percent' => $quiz->pass_percent,
                'max_attempts' => $quiz->max_attempts,
                'time_limit_minutes' => $quiz->time_limit_minutes,
                'question_order' => $quiz->question_order,
                'layout' => $quiz->layout,
                'hide_previous' => $quiz->hide_previous,
                'hide_question_number' => $quiz->hide_question_number,
                'shuffle_answers' => $quiz->shuffle_answers,
                'draw_count' => $quiz->draw_count,
                'show_answers' => $quiz->show_answers->value,
                'selected' => $selected,
            ],
            'stats' => [
                'attempts' => (clone $attempts)->count(),
                'pass_rate' => (clone $attempts)->count() ? (int) round(100 * (clone $attempts)->where('passed', true)->count() / (clone $attempts)->count()) : null,
            ],
            // Espace d'édition du formateur : les bonnes réponses y figurent (jamais côté apprenant).
            'bank' => $course->questions()->orderBy('id')->get()->map(fn (CourseQuestion $q) => [
                'ulid' => $q->ulid,
                'type' => $q->type->value,
                'type_label' => $q->type->label(),
                'prompt' => $q->prompt,
                'points' => $q->points,
                'options' => $q->options ?? [],
                'correct' => $q->type->isBasic() ? $q->correct : [],
                'data' => app(QuestionKinds::class)->forEditor($q),
                'explanation' => $q->explanation,
            ])->values(),
            'types' => QuestionType::options(),
            'showAnswersOptions' => ShowAnswers::options(),
        ]);
    }

    public function settings(Request $request, CourseQuiz $quiz): RedirectResponse
    {
        $this->authorizeCourse($request->user(), $quiz->lesson->course);
        $quiz->update($request->validate([
            'instructions' => ['nullable', 'string', 'max:10000'],
            'pass_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'max_attempts' => ['nullable', 'integer', 'min:1', 'max:50'],
            'time_limit_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'question_order' => ['required', Rule::in(['defined', 'random', 'ascending', 'descending'])],
            'layout' => ['required', Rule::in(['single', 'full'])],
            'hide_previous' => ['boolean'],
            'hide_question_number' => ['boolean'],
            'shuffle_answers' => ['boolean'],
            'draw_count' => ['nullable', 'integer', 'min:1', 'max:200'],
            'show_answers' => ['required', Rule::enum(ShowAnswers::class)],
        ]));

        return back()->with('success', 'Réglages du quiz enregistrés.');
    }

    /** Questions du quiz, dans l'ordre (choisies dans la banque du cours). */
    public function sync(Request $request, CourseQuiz $quiz): RedirectResponse
    {
        $course = $quiz->lesson->course;
        $this->authorizeCourse($request->user(), $course);
        $ulids = $request->validate(['questions' => ['array'], 'questions.*' => ['string']])['questions'] ?? [];
        $ids = CourseQuestion::query()->where('course_id', $course->id)->whereIn('ulid', $ulids)->pluck('id', 'ulid');
        $quiz->questions()->sync(collect($ulids)->filter(fn ($u) => $ids->has($u))->values()
            ->mapWithKeys(fn ($u, $i) => [$ids[$u] => ['position' => $i + 1]])->all());

        return back()->with('success', 'Questions du quiz mises à jour.');
    }

    public function storeQuestion(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeCourse($request->user(), $course);
        $question = new CourseQuestion(['course_id' => $course->id]);
        $question->fill($this->questionData($request))->save();

        if ($quizUlid = $request->input('attach_to')) {
            $quiz = CourseQuiz::query()->where('course_id', $course->id)->where('ulid', $quizUlid)->first();
            $quiz?->questions()->attach($question->id, ['position' => (int) $quiz->questions()->max('position') + 1]);
        }

        return back()->with('success', 'Question ajoutée à la banque.');
    }

    public function updateQuestion(Request $request, CourseQuestion $question): RedirectResponse
    {
        $this->authorizeCourse($request->user(), Course::query()->findOrFail($question->course_id));
        $question->update($this->questionData($request));

        return back()->with('success', 'Question mise à jour.');
    }

    public function destroyQuestion(Request $request, CourseQuestion $question): RedirectResponse
    {
        $this->authorizeCourse($request->user(), Course::query()->findOrFail($question->course_id));
        $question->delete();

        return back()->with('success', 'Question supprimée.');
    }

    /** @return array<string, mixed> */
    private function questionData(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::enum(QuestionType::class)],
            'prompt' => ['required', 'string', 'min:5', 'max:2000'],
            'points' => ['required', 'integer', 'min:1', 'max:20'],
            'options' => ['array', 'max:8'],
            'options.*' => ['nullable', 'string', 'max:500'],
            'correct' => ['array'],
            'correct.*' => ['integer', 'min:0', 'max:7'],
            'answers' => ['array', 'max:10'],
            'answers.*' => ['nullable', 'string', 'max:255'],
            'true_answer' => ['nullable', 'boolean'],
            'explanation' => ['nullable', 'string', 'max:2000'],
        ]);
        $type = QuestionType::from($data['type']);
        if (! $type->isBasic()) {
            $kinds = app(QuestionKinds::class);
            $rules = $kinds->rules($type);
            $extra = $rules === [] ? [] : $request->validate($rules, [], [
                'details.text' => 'texte', 'details.image' => 'image', 'details.zones' => 'zone attendue', 'details.points' => 'point attendu',
                'details.images' => 'images', 'details.images.*.url' => 'image', 'details.images.*.answer' => 'réponse de l’image',
                'details.min' => 'minimum', 'details.max' => 'maximum', 'details.step' => 'pas', 'details.from' => 'valeur attendue', 'details.to' => 'valeur maximale attendue',
            ])['details'] ?? [];
            [$options, $correct] = $kinds->build($type, $extra);

            return ['type' => $type, 'prompt' => $data['prompt'], 'points' => $data['points'], 'options' => $options, 'correct' => $correct, 'explanation' => $data['explanation'] ?? null];
        }

        [$options, $correct] = match ($type) {
            QuestionType::TrueFalse => [[['key' => 'vrai', 'text' => 'Vrai'], ['key' => 'faux', 'text' => 'Faux']], [($data['true_answer'] ?? true) ? 'vrai' : 'faux']],
            QuestionType::Short => [null, array_values(array_filter(array_map('trim', $data['answers'] ?? []), fn ($a) => $a !== ''))],
            default => $this->choiceData($data['options'] ?? [], $data['correct'] ?? [], $type),
        };
        if ($correct === []) {
            throw ValidationException::withMessages(['correct' => $type === QuestionType::Short ? 'Indiquez au moins une réponse acceptée.' : 'Cochez la ou les bonnes réponses.']);
        }

        return ['type' => $type, 'prompt' => $data['prompt'], 'points' => $data['points'], 'options' => $options, 'correct' => $correct, 'explanation' => $data['explanation'] ?? null];
    }

    /**
     * @param  array<int, ?string>  $texts
     * @param  array<int, int>  $correctIdx
     * @return array{0: list<array{key: string, text: string}>, 1: list<string>}
     */
    private function choiceData(array $texts, array $correctIdx, QuestionType $type): array
    {
        $options = [];
        $correct = [];
        foreach (array_values($texts) as $i => $text) {
            if (trim((string) $text) === '') {
                continue;
            }
            $key = chr(97 + count($options)); // a, b, c…
            $options[] = ['key' => $key, 'text' => trim((string) $text)];
            if (in_array($i, array_map('intval', $correctIdx), true)) {
                $correct[] = $key;
            }
        }
        if (count($options) < 2) {
            throw ValidationException::withMessages(['options' => 'Saisissez au moins deux réponses.']);
        }
        if ($type === QuestionType::Single && count($correct) > 1) {
            throw ValidationException::withMessages(['correct' => 'Une question à choix unique n’a qu’une bonne réponse.']);
        }

        return [$options, $correct];
    }
}
