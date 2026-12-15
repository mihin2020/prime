<?php

declare(strict_types=1);

namespace App\Modules\Metier\Services;

use App\Modules\Metier\Models\Survey;

/** Résultats agrégés d'une enquête, comparaison avant/après et export CSV. */
final class SurveyResults
{
    /** @return array{count: int, questions: array<int, array<string, mixed>>} */
    public static function aggregate(Survey $survey): array
    {
        $responses = $survey->responses()->get();
        $out = [];
        foreach ($survey->questions as $q) {
            $vals = $responses->map(fn ($r) => $r->answers[$q['key']] ?? null)->filter(fn ($v) => $v !== null && $v !== '')->values();
            $row = ['key' => $q['key'], 'label' => $q['label'], 'type' => $q['type'], 'answered' => $vals->count()];
            if ($q['type'] === 'rating') {
                $row['average'] = $vals->isEmpty() ? null : round($vals->avg(), 2);
                $row['distribution'] = collect(range(1, 5))->mapWithKeys(fn ($n) => [$n => $vals->filter(fn ($v) => (int) $v === $n)->count()])->all();
            } elseif ($q['type'] === 'choice') {
                $row['distribution'] = collect($q['options'] ?? [])->mapWithKeys(fn ($o) => [$o => $vals->filter(fn ($v) => $v === $o)->count()])->all();
            } else {
                $row['texts'] = $vals->all();
            }
            $out[] = $row;
        }

        return ['count' => $responses->count(), 'questions' => $out];
    }

    /**
     * Comparaison des moyennes par question de note entre l'enquête « avant » et l'enquête « après ».
     *
     * @return array<int, array{label: string, before: ?float, after: ?float, delta: ?float}>
     */
    public static function compare(Survey $after): array
    {
        $before = $after->before_survey_id ? Survey::query()->find($after->before_survey_id) : null;
        if ($before === null) {
            return [];
        }
        $b = collect(self::aggregate($before)['questions'])->keyBy('label');
        $rows = [];
        foreach (self::aggregate($after)['questions'] as $q) {
            if ($q['type'] !== 'rating') {
                continue;
            }
            $prev = $b->get($q['label']);
            $bv = $prev['average'] ?? null;
            $rows[] = ['label' => $q['label'], 'before' => $bv, 'after' => $q['average'], 'delta' => ($bv !== null && $q['average'] !== null) ? round($q['average'] - $bv, 2) : null];
        }

        return $rows;
    }

    public static function csv(Survey $survey): string
    {
        $fh = fopen('php://temp', 'r+');
        fputcsv($fh, array_merge(['Date', 'Répondant'], array_map(fn ($q) => $q['label'], $survey->questions)), ';');
        foreach ($survey->responses()->orderBy('id')->get() as $r) {
            fputcsv($fh, array_merge([$r->created_at?->format('Y-m-d H:i'), $r->respondent ?? 'Anonyme'], array_map(fn ($q) => (string) ($r->answers[$q['key']] ?? ''), $survey->questions)), ';');
        }
        rewind($fh);

        return "\xEF\xBB\xBF".stream_get_contents($fh);
    }
}
