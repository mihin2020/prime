<?php

declare(strict_types=1);

namespace App\Modules\Cours\Services;

use App\Modules\Cours\Enums\QuestionType;
use App\Modules\Cours\Models\CourseQuestion;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Ce qui change d'un type de question à l'autre : enregistrement, présentation à l'apprenant
 * (sans jamais livrer la réponse), nettoyage de sa réponse et notation.
 */
class QuestionKinds
{
    private const IMAGE = 'regex:#^(/storage/|https://)#';

    /** @return array<string, mixed> règles de validation des champs `details.*` */
    public function rules(QuestionType $type): array
    {
        $image = ['required', 'string', 'max:500', self::IMAGE];

        return match ($type) {
            QuestionType::Matching => ['details.pairs' => ['required', 'array', 'max:10'], 'details.pairs.*.left' => ['nullable', 'string', 'max:300'], 'details.pairs.*.right' => ['nullable', 'string', 'max:300']],
            QuestionType::Ordering => ['details.items' => ['required', 'array', 'max:10'], 'details.items.*' => ['nullable', 'string', 'max:300']],
            QuestionType::FillBlank => ['details.text' => ['required', 'string', 'max:3000']],
            QuestionType::ImageAnswer => ['details.images' => ['required', 'array', 'min:1', 'max:8'], 'details.images.*.url' => $image, 'details.images.*.answer' => ['required', 'string', 'max:255']],
            QuestionType::Pin, QuestionType::ImageMarking => [
                'details.image' => $image, 'details.zones' => ['required', 'array', 'min:1', 'max:10'],
                'details.zones.*.x' => ['required', 'numeric', 'between:0,100'], 'details.zones.*.y' => ['required', 'numeric', 'between:0,100'],
                'details.zones.*.w' => ['required', 'numeric', 'between:1,100'], 'details.zones.*.h' => ['required', 'numeric', 'between:1,100'],
            ],
            QuestionType::Range => [
                'details.min' => ['required', 'numeric'], 'details.max' => ['required', 'numeric', 'gt:details.min'], 'details.step' => ['required', 'numeric', 'gt:0'],
                'details.unit' => ['nullable', 'string', 'max:20'], 'details.from' => ['required', 'numeric', 'gte:details.min', 'lte:details.max'], 'details.to' => ['nullable', 'numeric', 'gte:details.from', 'lte:details.max'],
            ],
            QuestionType::Graph => [
                'details.min' => ['required', 'integer', 'between:-50,50'], 'details.max' => ['required', 'integer', 'gt:details.min', 'between:-50,50'],
                'details.points' => ['required', 'array', 'min:1', 'max:10'], 'details.points.*' => ['array', 'size:2'], 'details.points.*.*' => ['integer'],
            ],
            QuestionType::Puzzle => ['details.image' => $image, 'details.size' => ['required', 'integer', 'between:2,4']],
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: array<mixed>|null, 1: array<mixed>} [options, correct]
     */
    public function build(QuestionType $type, array $data): array
    {
        return match ($type) {
            QuestionType::Matching => $this->buildMatching($data['pairs'] ?? []),
            QuestionType::Ordering => $this->buildOrdering($data['items'] ?? []),
            QuestionType::FillBlank => $this->buildBlanks((string) ($data['text'] ?? '')),
            QuestionType::Essay => [null, []],
            QuestionType::ImageAnswer => $this->buildImages($data['images']),
            QuestionType::Pin, QuestionType::ImageMarking => $this->buildZones($type, $data),
            QuestionType::Range => [
                ['min' => (float) $data['min'], 'max' => (float) $data['max'], 'step' => (float) $data['step'], 'unit' => $data['unit'] ?? ''],
                [(float) $data['from'], (float) ($data['to'] ?? $data['from'])],
            ],
            QuestionType::Graph => [
                ['min' => (int) $data['min'], 'max' => (int) $data['max'], 'count' => count($data['points'])],
                array_values(array_map(fn ($p) => [(int) $p[0], (int) $p[1]], $data['points'])),
            ],
            QuestionType::Puzzle => [['image' => $data['image'], 'size' => (int) $data['size']], range(0, ((int) $data['size']) ** 2 - 1)],
            default => [null, []],
        };
    }

    /** @return array<string, mixed>|null champs du formulaire d'édition */
    public function forEditor(CourseQuestion $q): ?array
    {
        $options = $q->options ?? [];
        $correct = $q->correct;
        $text = fn (): array => collect($options)->pluck('text', 'key')->all();

        return match ($q->type) {
            QuestionType::Matching => ['pairs' => array_map(fn ($o) => ['left' => $o['text'], 'right' => $correct[$o['key']] ?? ''], $options)],
            QuestionType::Ordering => ['items' => array_map(fn ($k) => $text()[$k] ?? '', $correct)],
            QuestionType::FillBlank => ['text' => collect($options['segments'] ?? [])->map(fn ($s, $i) => $s.(isset($correct[$i]) ? '['.implode('|', $correct[$i]).']' : ''))->implode('')],
            QuestionType::Essay => [],
            QuestionType::ImageAnswer => ['images' => array_map(fn ($o) => ['url' => $o['image'], 'answer' => $correct[$o['key']] ?? ''], $options)],
            QuestionType::Pin, QuestionType::ImageMarking => ['image' => $options['image'] ?? '', 'zones' => $correct],
            QuestionType::Range => [...$options, 'from' => $correct[0] ?? null, 'to' => $correct[1] ?? null],
            QuestionType::Graph => ['min' => $options['min'] ?? -5, 'max' => $options['max'] ?? 5, 'points' => $correct],
            QuestionType::Puzzle => $options,
            default => null,
        };
    }

    /** @return list<int|string> ordre de présentation propre à la tentative */
    public function order(CourseQuestion $q, bool $shuffle): array
    {
        $keys = fn () => collect($q->options ?? [])->pluck('key');

        return match ($q->type) {
            QuestionType::Single, QuestionType::Multiple, QuestionType::TrueFalse, QuestionType::ImageAnswer => ($shuffle ? $keys()->shuffle() : $keys())->values()->all(),
            // Toujours mélangés, et jamais dans l'ordre attendu.
            QuestionType::Matching => $this->scramble($keys()->all()),
            QuestionType::Ordering => $this->scramble(array_values($q->correct)),
            QuestionType::Puzzle => $this->scramble($q->correct),
            default => [],
        };
    }

    /**
     * @param  list<int|string>  $order
     * @return array{options: list<array<string, mixed>>, extra: array<string, mixed>}
     */
    public function publicData(CourseQuestion $q, array $order): array
    {
        $options = $q->options ?? [];
        $byKey = fn () => collect($options)->keyBy('key');
        $choices = fn (): array => collect($order)->map(fn ($k) => ['key' => $k, 'text' => (string) ($byKey()->get($k)['text'] ?? '')])->values()->all();

        return match ($q->type) {
            QuestionType::Single, QuestionType::Multiple, QuestionType::TrueFalse, QuestionType::Ordering => ['options' => $choices(), 'extra' => []],
            QuestionType::Matching => ['options' => array_values($options), 'extra' => ['choices' => array_map(fn ($k) => $q->correct[$k] ?? '', $order)]],
            QuestionType::ImageAnswer => ['options' => collect($order)->map(fn ($k) => ['key' => $k, 'image' => $byKey()->get($k)['image'] ?? ''])->values()->all(), 'extra' => []],
            QuestionType::Puzzle => ['options' => [], 'extra' => [...$options, 'tiles' => $order]],
            QuestionType::FillBlank, QuestionType::Pin, QuestionType::ImageMarking, QuestionType::Range, QuestionType::Graph => ['options' => [], 'extra' => $options],
            default => ['options' => [], 'extra' => []],
        };
    }

    /** Réponse reçue du navigateur, ramenée à la forme attendue (tailles bornées). */
    public function clean(QuestionType $type, mixed $value): mixed
    {
        $str = fn ($v, int $max = 500): string => is_scalar($v) ? mb_substr((string) $v, 0, $max) : '';
        $list = fn (): array => is_array($value) ? array_slice(array_values($value), 0, 50) : [];
        if ($value === null) {
            return null;
        }

        return match ($type) {
            QuestionType::Multiple, QuestionType::Ordering, QuestionType::FillBlank => array_map($str, $list()),
            QuestionType::Matching, QuestionType::ImageAnswer => is_array($value) ? array_map($str, array_slice($value, 0, 50, true)) : [],
            QuestionType::Pin, QuestionType::ImageMarking, QuestionType::Graph => array_values(array_map(
                fn ($p) => [(float) $p[0], (float) $p[1]],
                array_filter($list(), fn ($p) => is_array($p) && isset($p[0], $p[1]) && is_numeric($p[0]) && is_numeric($p[1])),
            )),
            QuestionType::Puzzle => array_map(fn ($v) => (int) $str($v), $list()),
            QuestionType::Essay => $str($value, 10000),
            QuestionType::Range => is_numeric($value) ? (float) $value : null,
            default => is_scalar($value) ? $str($value) : null,
        };
    }

    /** Les questions rédigées sont notées par le formateur, jamais automatiquement. */
    public function isCorrect(CourseQuestion $q, mixed $given): bool
    {
        $correct = $q->correct;
        $given = $this->clean($q->type, $given);

        return match ($q->type) {
            QuestionType::Single, QuestionType::TrueFalse => $given !== null && in_array((string) $given, array_map('strval', $correct), true),
            QuestionType::Multiple => is_array($given) && $this->sameSet($given, array_map('strval', $correct)),
            QuestionType::Short => $given !== null && $this->among((string) $given, $correct),
            QuestionType::FillBlank => is_array($given) && count($given) === count($correct)
                && collect($correct)->every(fn ($alts, $i) => $this->among($given[$i] ?? '', $alts)),
            QuestionType::Matching => is_array($given) && collect($correct)->every(fn ($right, $k) => $this->among($given[$k] ?? '', [$right])),
            QuestionType::ImageAnswer => is_array($given) && collect($correct)->every(fn ($answer, $k) => $this->among($given[$k] ?? '', explode('|', $answer))),
            QuestionType::Ordering => $given === array_values($correct),
            QuestionType::Puzzle => $given === array_values($correct),
            QuestionType::Pin, QuestionType::ImageMarking => is_array($given) && count($given) === count($correct) && $this->zonesHit($correct, $given),
            QuestionType::Range => is_float($given) && $given >= $correct[0] - 1e-9 && $given <= $correct[1] + 1e-9,
            QuestionType::Graph => is_array($given) && $this->sameSet(array_map(fn ($p) => (int) $p[0].';'.(int) $p[1], $given), array_map(fn ($p) => $p[0].';'.$p[1], $correct)),
            QuestionType::Essay => false,
        };
    }

    /** @return list<string> réponse de l'apprenant, en clair */
    public function describe(CourseQuestion $q, mixed $given): array
    {
        $given = $this->clean($q->type, $given);
        if ($given === null || $given === '' || $given === []) {
            return [];
        }

        return match ($q->type) {
            QuestionType::Pin, QuestionType::ImageMarking => [count($given).' repère(s) placé(s) sur l’image'],
            QuestionType::Puzzle => [$given === array_values($q->correct) ? 'Image reconstituée' : 'Puzzle incomplet'],
            default => $this->readable($q, $given),
        };
    }

    /** @return list<string> réponse attendue, en clair */
    public function expected(CourseQuestion $q): array
    {
        return match ($q->type) {
            QuestionType::Essay => [],
            QuestionType::FillBlank => array_map(fn ($alts) => (string) ($alts[0] ?? ''), $q->correct),
            QuestionType::Pin, QuestionType::ImageMarking => ['la ou les zones prévues sur l’image'],
            QuestionType::Puzzle => ['Image reconstituée'],
            QuestionType::Range => [$q->correct[0] === $q->correct[1] ? (string) $q->correct[0] : "entre {$q->correct[0]} et {$q->correct[1]}"],
            default => $this->readable($q, $q->correct),
        };
    }

    /** @return list<string> */
    private function readable(CourseQuestion $q, mixed $value): array
    {
        $options = $q->options ?? [];
        $label = fn ($k): string => (string) (collect($options)->keyBy('key')->get((string) $k)['text'] ?? '');
        $values = is_array($value) ? $value : [$value];

        return match ($q->type) {
            QuestionType::Single, QuestionType::Multiple, QuestionType::TrueFalse, QuestionType::Ordering => array_values(array_map($label, $values)),
            QuestionType::Matching => collect($values)->map(fn ($right, $k) => $label($k).' → '.$right)->values()->all(),
            QuestionType::Graph => array_values(array_map(fn ($p) => '('.($p[0] + 0).' ; '.($p[1] + 0).')', $values)),
            QuestionType::Short => array_values(array_map('strval', $values)),
            default => array_values(array_map(fn ($v) => (string) $v, $values)),
        };
    }

    /** @param list<mixed> $items @return list<mixed> */
    private function scramble(array $items): array
    {
        if (count($items) < 2) {
            return $items;
        }
        $original = $items;
        do {
            shuffle($items);
        } while ($items === $original);

        return $items;
    }

    /** @param list<array{key: string, text: string}|mixed> $pairs */
    private function buildMatching(array $pairs): array
    {
        $pairs = array_values(array_filter($pairs, fn ($p) => trim((string) ($p['left'] ?? '')) !== '' && trim((string) ($p['right'] ?? '')) !== ''));
        $this->need(count($pairs) >= 2, 'details.pairs', 'Saisissez au moins deux paires complètes.');
        $options = [];
        $correct = [];
        foreach ($pairs as $pair) {
            $key = Str::lower(Str::random(6));
            $options[] = ['key' => $key, 'text' => trim($pair['left'])];
            $correct[$key] = trim($pair['right']);
        }

        return [$options, $correct];
    }

    /** @param list<?string> $items saisis dans l'ordre attendu */
    private function buildOrdering(array $items): array
    {
        $items = array_values(array_filter(array_map(fn ($i) => trim((string) $i), $items), fn ($i) => $i !== ''));
        $this->need(count($items) >= 2, 'details.items', 'Saisissez au moins deux éléments.');
        // Clés au hasard : elles ne doivent rien dire de l'ordre attendu.
        $options = array_map(fn ($i) => ['key' => Str::lower(Str::random(6)), 'text' => $i], $items);

        return [$options, array_column($options, 'key')];
    }

    private function buildBlanks(string $text): array
    {
        $parts = preg_split('/\[([^\[\]]+)\]/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text];
        $segments = [];
        $correct = [];
        foreach ($parts as $i => $part) {
            if ($i % 2 === 0) {
                $segments[] = $part;
            } else {
                $correct[] = array_values(array_filter(array_map('trim', explode('|', $part)), fn ($a) => $a !== ''));
            }
        }
        $this->need($correct !== [] && ! in_array([], $correct, true), 'details.text', 'Placez chaque mot à trouver entre crochets, par exemple : La [cotisation] finance la mutuelle.');

        return [['segments' => $segments], $correct];
    }

    /** @param list<array{url: string, answer: string}> $images */
    private function buildImages(array $images): array
    {
        $options = [];
        $correct = [];
        foreach (array_values($images) as $image) {
            $key = Str::lower(Str::random(6));
            $options[] = ['key' => $key, 'image' => $image['url']];
            $correct[$key] = trim($image['answer']);
        }

        return [$options, $correct];
    }

    /** @param array<string, mixed> $data */
    private function buildZones(QuestionType $type, array $data): array
    {
        $zones = array_values(array_map(fn ($z) => array_map(fn ($v) => round((float) $v, 2), ['x' => $z['x'], 'y' => $z['y'], 'w' => $z['w'], 'h' => $z['h']]), $data['zones']));
        if ($type === QuestionType::Pin) {
            $zones = [end($zones)];
        }

        return [['image' => $data['image'], 'count' => count($zones)], $zones];
    }

    /** Chaque zone doit recevoir son propre repère. */
    private function zonesHit(array $zones, array $points): bool
    {
        foreach ($zones as $z) {
            $hit = null;
            foreach ($points as $i => [$x, $y]) {
                if ($x >= $z['x'] && $x <= $z['x'] + $z['w'] && $y >= $z['y'] && $y <= $z['y'] + $z['h']) {
                    $hit = $i;
                    break;
                }
            }
            if ($hit === null) {
                return false;
            }
            unset($points[$hit]);
        }

        return true;
    }

    /** @param list<string> $accepted insensible à la casse, aux accents et aux espaces multiples */
    private function among(string $value, array $accepted): bool
    {
        $norm = fn (string $v): string => (string) Str::of(Str::ascii($v))->lower()->squish();

        return $norm($value) !== '' && in_array($norm($value), array_map($norm, $accepted), true);
    }

    /** @param list<string> $a @param list<string> $b */
    private function sameSet(array $a, array $b): bool
    {
        $a = array_values(array_unique($a));
        $b = array_values(array_unique($b));
        sort($a);
        sort($b);

        return $a === $b;
    }

    private function need(bool $condition, string $field, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }
}
