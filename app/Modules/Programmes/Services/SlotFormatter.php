<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Services;

use App\Modules\Programmes\Models\CohortSlot;
use Illuminate\Support\Collection;

/**
 * Libellés des créneaux en GMT : « Lundi et mercredi, 19 h – 20 h GMT ».
 */
class SlotFormatter
{
    public const DAYS = [1 => 'lundi', 2 => 'mardi', 3 => 'mercredi', 4 => 'jeudi', 5 => 'vendredi', 6 => 'samedi', 7 => 'dimanche'];

    /** « 19:00 » → « 19 h », « 19:30 » → « 19 h 30 ». */
    public static function time(string $time): string
    {
        [$h, $m] = array_map('intval', explode(':', $time) + [0, 0]);

        return $m === 0 ? "{$h} h" : sprintf('%d h %02d', $h, $m);
    }

    /** @param list<string> $items */
    public static function joinFr(array $items): string
    {
        if (count($items) <= 1) {
            return $items[0] ?? '';
        }
        $last = array_pop($items);

        return implode(', ', $items).' et '.$last;
    }

    /** @param Collection<int, CohortSlot> $slots */
    public static function label(Collection $slots, bool $withGmt = true): string
    {
        if ($slots->isEmpty()) {
            return 'Créneaux communiqués prochainement';
        }

        $groups = $slots->sortBy(['weekday', 'starts_at'])
            ->groupBy(fn (CohortSlot $s) => $s->startTime().'-'.$s->endTime());

        $suffix = $withGmt ? ' GMT' : '';

        if ($groups->count() === 1) {
            /** @var CohortSlot $first */
            $first = $slots->first();
            $days = $slots->sortBy('weekday')->pluck('weekday')->unique()->map(fn (int $d) => self::DAYS[$d])->values()->all();

            return ucfirst(self::joinFr($days)).', '.self::time($first->startTime()).' – '.self::time($first->endTime()).$suffix;
        }

        $parts = $slots->sortBy(['weekday', 'starts_at'])
            ->map(fn (CohortSlot $s) => self::DAYS[$s->weekday].' '.self::time($s->startTime()).' – '.self::time($s->endTime()))
            ->values()->all();

        return ucfirst(self::joinFr($parts)).$suffix;
    }

    /** Version courte pour les tableaux : « Lun. et mer. · 19 h – 20 h ». */
    public static function short(Collection $slots): string
    {
        if ($slots->isEmpty()) {
            return '—';
        }
        $abbr = [1 => 'lun.', 2 => 'mar.', 3 => 'mer.', 4 => 'jeu.', 5 => 'ven.', 6 => 'sam.', 7 => 'dim.'];
        $days = $slots->sortBy('weekday')->pluck('weekday')->unique()->map(fn (int $d) => $abbr[$d])->values()->all();
        /** @var CohortSlot $first */
        $first = $slots->first();

        return ucfirst(self::joinFr($days)).' · '.self::time($first->startTime()).' – '.self::time($first->endTime());
    }
}
