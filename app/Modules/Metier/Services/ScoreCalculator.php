<?php

declare(strict_types=1);

namespace App\Modules\Metier\Services;

use App\Modules\Metier\Models\DiagnosticResponse;
use Illuminate\Support\Collection;

/** Calculs de scores pondérés : diagnostic 360° (notes 1-5) et visite mystère (notes 0-5, résultat en %). */
final class ScoreCalculator
{
    /**
     * @param  array{dimensions: array<int, array<string, mixed>>}  $snapshot
     * @param  Collection<int, DiagnosticResponse>  $responses
     * @return array{dimensions: array<int, array<string, mixed>>, global: ?float, global_internal: ?float, global_external: ?float, counts: array<string, int>}
     */
    public static function diagnostic(array $snapshot, Collection $responses): array
    {
        $dims = [];
        foreach ($snapshot['dimensions'] ?? [] as $d) {
            $row = ['key' => $d['key'], 'label' => $d['label'], 'weight' => (float) ($d['weight'] ?? 1), 'all' => null, 'internal' => null, 'external' => null, 'gap' => null];
            foreach (['all' => $responses, 'internal' => $responses->where('kind', 'internal'), 'external' => $responses->where('kind', 'external')] as $set => $subset) {
                $row[$set] = self::dimensionScore($d, $subset);
            }
            $row['gap'] = ($row['internal'] !== null && $row['external'] !== null) ? round($row['internal'] - $row['external'], 2) : null;
            $dims[] = $row;
        }

        return [
            'dimensions' => $dims,
            'global' => self::weighted($dims, 'all'),
            'global_internal' => self::weighted($dims, 'internal'),
            'global_external' => self::weighted($dims, 'external'),
            'counts' => ['internal' => $responses->where('kind', 'internal')->count(), 'external' => $responses->where('kind', 'external')->count()],
        ];
    }

    /** Moyenne des moyennes de critères d'une dimension (échelle 1-5). */
    private static function dimensionScore(array $dimension, Collection $responses): ?float
    {
        $means = [];
        foreach ($dimension['criteria'] ?? [] as $c) {
            $vals = $responses->map(fn ($r) => $r->scores[$c['key']] ?? null)->filter(fn ($v) => $v !== null)->map(fn ($v) => (float) $v);
            if ($vals->isNotEmpty()) {
                $means[] = $vals->avg();
            }
        }

        return $means === [] ? null : round(array_sum($means) / count($means), 2);
    }

    private static function weighted(array $dims, string $set): ?float
    {
        $sum = 0.0;
        $w = 0.0;
        foreach ($dims as $d) {
            if ($d[$set] !== null) {
                $sum += $d[$set] * $d['weight'];
                $w += $d['weight'];
            }
        }

        return $w > 0 ? round($sum / $w, 2) : null;
    }

    /**
     * Recommandations automatiques : dimensions faibles (< 3/5) et écarts de perception (≥ 1 point).
     *
     * @return array<int, string>
     */
    public static function recommendations(array $result): array
    {
        $out = [];
        foreach ($result['dimensions'] as $d) {
            if ($d['all'] !== null && $d['all'] < 3) {
                $out[] = 'Priorité : renforcer la dimension « '.$d['label'].' » (score '.number_format($d['all'], 2, ',', '').' / 5).';
            }
            if ($d['gap'] !== null && abs($d['gap']) >= 1) {
                $out[] = 'Écart de perception sur « '.$d['label'].' » : l’équipe interne note '.($d['gap'] > 0 ? 'plus haut' : 'plus bas').' que les parties prenantes externes ('.number_format(abs($d['gap']), 2, ',', '').' point). Organiser un temps d’échange pour comprendre cette différence.';
            }
        }

        return $out === [] ? ['Aucune faiblesse majeure détectée : consolider les pratiques actuelles et mesurer à nouveau dans 6 mois.'] : $out;
    }

    /**
     * Visite mystère : note 0-5 par critère, score en pourcentage par section puis global (pondérés).
     *
     * @param  array<int, array<string, mixed>>  $sections
     * @param  array<string, array{note: mixed}>  $answers
     * @return array{global: ?float, sections: array<int, array<string, mixed>>}
     */
    public static function mystery(array $sections, array $answers): array
    {
        $rows = [];
        $sum = 0.0;
        $w = 0.0;
        foreach ($sections as $s) {
            $cs = 0.0;
            $cw = 0.0;
            foreach ($s['criteria'] ?? [] as $c) {
                $note = $answers[$c['key']]['note'] ?? null;
                if ($note !== null && $note !== '') {
                    $weight = (float) ($c['weight'] ?? 1);
                    $cs += ((float) $note) * $weight;
                    $cw += $weight;
                }
            }
            $score = $cw > 0 ? round($cs / $cw / 5 * 100, 2) : null;
            $sw = (float) ($s['weight'] ?? 1);
            $rows[] = ['key' => $s['key'], 'label' => $s['label'], 'weight' => $sw, 'score' => $score];
            if ($score !== null) {
                $sum += $score * $sw;
                $w += $sw;
            }
        }

        return ['global' => $w > 0 ? round($sum / $w, 2) : null, 'sections' => $rows];
    }
}
