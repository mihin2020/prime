<?php

declare(strict_types=1);

namespace App\Modules\Ia\Services;

use App\Modules\Ia\Services\Providers\AiException;

/** Validation stricte des sorties JSON (plan, quiz) : sinon le brouillon est rejeté. */
class DraftValidator
{
    /** @return array<string, mixed> */
    private function decode(string $raw): array
    {
        $raw = trim((string) preg_replace('/^```(?:json)?|```$/mi', '', trim($raw)));
        $start = strpos($raw, '{');
        $end = strrpos($raw, '}');
        $data = ($start !== false && $end !== false && $end > $start) ? json_decode(substr($raw, $start, $end - $start + 1), true) : null;
        if (! is_array($data)) {
            throw $this->reject();
        }

        return $data;
    }

    private function reject(): AiException
    {
        return new AiException('Le brouillon généré n’a pas le format attendu et a été rejeté. Réessayez.', 422, 'invalid_format');
    }

    private function str(mixed $v, int $max): ?string
    {
        return is_string($v) && trim($v) !== '' && mb_strlen($v) <= $max ? trim(strip_tags($v)) : null;
    }

    /** @return array{questions: list<array{question: string, choices: list<string>, answer: int, explanation: string}>} */
    public function quiz(string $raw): array
    {
        $questions = $this->decode($raw)['questions'] ?? null;
        if (! is_array($questions) || ! array_is_list($questions) || count($questions) !== 5) {
            throw $this->reject();
        }
        $out = [];
        foreach ($questions as $q) {
            $choices = is_array($q) ? ($q['choices'] ?? null) : null;
            $answer = $q['answer'] ?? null;
            if (! is_array($choices) || ! array_is_list($choices) || count($choices) < 2 || count($choices) > 6
                || ! is_int($answer) || $answer < 0 || $answer >= count($choices)
                || ($question = $this->str($q['question'] ?? null, 400)) === null) {
                throw $this->reject();
            }
            $clean = array_map(fn ($c) => $this->str($c, 300), $choices);
            if (in_array(null, $clean, true) || count(array_unique($clean)) !== count($clean)) {
                throw $this->reject();
            }
            $out[] = ['question' => $question, 'choices' => $clean, 'answer' => $answer, 'explanation' => (string) $this->str($q['explanation'] ?? 'Voir le texte de la leçon.', 600)];
        }

        return ['questions' => $out];
    }

    /** @return array{chapters: list<array{title: string, lessons: list<string>}>} */
    public function plan(string $raw): array
    {
        $chapters = $this->decode($raw)['chapters'] ?? null;
        if (! is_array($chapters) || ! array_is_list($chapters) || $chapters === [] || count($chapters) > 12) {
            throw $this->reject();
        }
        $out = [];
        foreach ($chapters as $c) {
            $lessons = is_array($c) ? ($c['lessons'] ?? null) : null;
            if (! is_array($lessons) || ! array_is_list($lessons) || $lessons === [] || count($lessons) > 12 || ($title = $this->str($c['title'] ?? null, 150)) === null) {
                throw $this->reject();
            }
            $clean = array_map(fn ($l) => $this->str($l, 150), $lessons);
            if (in_array(null, $clean, true)) {
                throw $this->reject();
            }
            $out[] = ['title' => $title, 'lessons' => $clean];
        }

        return ['chapters' => $out];
    }

    /** @param array{questions: list<array<string, mixed>>} $quiz */
    public function quizText(array $quiz): string
    {
        $lines = [];
        foreach ($quiz['questions'] as $i => $q) {
            $lines[] = ($i + 1).'. '.$q['question'];
            foreach ($q['choices'] as $j => $c) {
                $lines[] = '   '.chr(97 + $j).') '.$c.($j === $q['answer'] ? '  (bonne réponse)' : '');
            }
            $lines[] = '   Explication : '.$q['explanation'];
        }

        return implode("\n", $lines);
    }

    /** @param array{chapters: list<array<string, mixed>>} $plan */
    public function planText(array $plan): string
    {
        $lines = [];
        foreach ($plan['chapters'] as $i => $c) {
            $lines[] = 'Chapitre '.($i + 1).' : '.preg_replace('/^Chapitre\s*\d+\s*:\s*/iu', '', $c['title']);
            foreach ($c['lessons'] as $l) {
                $lines[] = '  - '.$l;
            }
        }

        return implode("\n", $lines);
    }
}
