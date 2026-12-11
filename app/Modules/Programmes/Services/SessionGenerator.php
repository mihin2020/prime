<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Services;

use App\Modules\Programmes\Enums\SessionStatus;
use App\Modules\Programmes\Events\CohortSessionRescheduled;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Models\CohortSession;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Génère les séances d'une cohorte à partir de ses créneaux hebdomadaires,
 * entre la date de début et la date de fin, hors dates exclues (COH-03).
 *
 * La génération est idempotente : les séances déjà tenues, reportées ou annulées
 * sont conservées, ainsi que toute séance ayant des présences ; seules les séances
 * planifiées qui ne correspondent plus à un créneau sont supprimées.
 */
class SessionGenerator
{
    /**
     * Calcule les dates prévues (UTC) sans rien enregistrer.
     *
     * @return array<string, array{0: CarbonImmutable, 1: CarbonImmutable}> indexé par « Y-m-d H:i »
     */
    public function plan(Cohort $cohort): array
    {
        $cohort->loadMissing(['slots', 'excludedDates']);
        $excluded = $cohort->excludedDates->map(fn ($d) => $d->date->format('Y-m-d'))->flip();
        $planned = [];

        $day = CarbonImmutable::parse($cohort->starts_on->format('Y-m-d'), 'UTC');
        $last = CarbonImmutable::parse($cohort->ends_on->format('Y-m-d'), 'UTC');

        for (; $day->lessThanOrEqualTo($last); $day = $day->addDay()) {
            if ($excluded->has($day->format('Y-m-d'))) {
                continue;
            }
            foreach ($cohort->slots as $slot) {
                if ($slot->weekday !== $day->isoWeekday()) {
                    continue;
                }
                $start = CarbonImmutable::parse($day->format('Y-m-d').' '.$slot->startTime(), 'UTC');
                $end = CarbonImmutable::parse($day->format('Y-m-d').' '.$slot->endTime(), 'UTC');
                if ($end->lessThanOrEqualTo($start)) {
                    $end = $end->addDay();
                }
                $planned[$start->format('Y-m-d H:i')] = [$start, $end];
            }
        }
        ksort($planned);

        return $planned;
    }

    /** Crée ou met à jour les séances ; renvoie le nombre de séances non annulées. */
    public function generate(Cohort $cohort): int
    {
        $planned = $this->plan($cohort);
        $tz = config('app.timezone');

        return DB::transaction(function () use ($cohort, $planned, $tz): int {
            $existing = CohortSession::query()->where('cohort_id', $cohort->id)->withCount('attendances')->get();

            foreach ($existing as $session) {
                $key = ($session->original_starts_at ?? $session->starts_at)->copy()->utc()->format('Y-m-d H:i');
                $isPlanned = array_key_exists($key, $planned);
                unset($planned[$key]);

                if ($session->status === SessionStatus::Scheduled && ! $isPlanned && $session->attendances_count === 0) {
                    $session->delete();
                }
            }

            foreach ($planned as [$start, $end]) {
                CohortSession::query()->create([
                    'cohort_id' => $cohort->id,
                    'number' => 0,
                    'starts_at' => $start->setTimezone($tz),
                    'ends_at' => $end->setTimezone($tz),
                    'status' => SessionStatus::Scheduled,
                ]);
            }

            return $this->renumber($cohort);
        });
    }

    /** Numérote les séances non annulées dans l'ordre chronologique (1, 2, 3…). */
    public function renumber(Cohort $cohort): int
    {
        $n = 0;
        $sessions = CohortSession::query()->where('cohort_id', $cohort->id)->orderBy('starts_at')->get();
        foreach ($sessions as $session) {
            $number = $session->status === SessionStatus::Cancelled ? 0 : ++$n;
            if ($session->number !== $number) {
                $session->forceFill(['number' => $number])->save();
            }
        }

        return $n;
    }

    /** Reporte une séance à une nouvelle date, en conservant sa durée. */
    public function reschedule(CohortSession $session, CarbonImmutable $newStart): CohortSession
    {
        $duration = $session->starts_at->diffInMinutes($session->ends_at);
        $previous = $session->starts_at->copy();
        $tz = config('app.timezone');

        $session->forceFill([
            'original_starts_at' => $session->original_starts_at ?? $session->starts_at,
            'starts_at' => $newStart->setTimezone($tz),
            'ends_at' => $newStart->addMinutes((int) $duration)->setTimezone($tz),
            'status' => SessionStatus::Postponed,
        ])->save();

        $session->loadMissing('cohort');
        $this->renumber($session->cohort);

        // Les notifications aux inscrits (COH-12) écouteront cet événement.
        CohortSessionRescheduled::dispatch($session->id, $previous->toImmutable());

        return $session->refresh();
    }
}
