<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Services;

use App\Modules\Programmes\Enums\CohortStatus;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Models\Programme;
use Illuminate\Database\Eloquent\Collection;

/**
 * Flux publics `programmes.featured` et `cohorts.upcoming` (contrat PublicFeeds)
 * et requêtes partagées par les pages publiques.
 */
class ProgrammeFeeds
{
    public function __construct(private readonly ProgrammePresenter $presenter) {}

    /** Prochaine cohorte publique (non terminée) de chaque programme. @param Collection<int, Programme> $programmes */
    public function nextCohorts(Collection $programmes): \Illuminate\Support\Collection
    {
        return Cohort::query()
            ->whereIn('programme_id', $programmes->modelKeys())
            ->whereIn('status', CohortStatus::publicValues())
            ->whereDate('ends_on', '>=', today())
            ->with(['slots', 'programme'])
            ->withSeatsTaken()
            ->orderBy('starts_on')
            ->get()
            ->groupBy('programme_id')
            ->map(fn ($c) => $c->first());
    }

    /** @return list<array<string, mixed>> */
    public function featured(int $limit = 6): array
    {
        $programmes = Programme::query()->published()
            ->orderByDesc('is_featured')->orderBy('position')->orderBy('title')
            ->limit($limit)->get();
        $next = $this->nextCohorts($programmes);

        return $programmes->map(fn (Programme $p) => $this->presenter->programmeSummary($p, $next->get($p->id)))->values()->all();
    }

    /** Prochaines cohortes publiques (démarrage à venir ou en cours). @return list<array<string, mixed>> */
    public function upcoming(int $limit = 6): array
    {
        return Cohort::query()
            ->visibleToPublic()
            ->whereDate('ends_on', '>=', today())
            ->with(['slots', 'programme'])
            ->withSeatsTaken()
            ->orderBy('starts_on')
            ->limit($limit)
            ->get()
            ->map(fn (Cohort $c) => [
                'ulid' => $c->ulid,
                'title' => $c->programme->title,
                'programme' => $c->programme->title,
                'badge' => $c->programme->badge,
                'cohort' => $c->name,
                'date' => $c->starts_on->format('Y-m-d'),
                'ends_on' => $c->ends_on->format('Y-m-d'),
                'time_gmt' => ($first = $c->slots->first()) ? SlotFormatter::time($first->startTime()).' GMT' : null,
                'slots_label' => $c->slotsLabel(),
                'status' => $c->status->value,
                'status_label' => $c->status->label(),
                'url' => route('programmes.show', ['programme' => $c->programme->slug, 'cohorte' => $c->ulid]),
                'seats_left' => $c->seatsLeft(),
            ])->values()->all();
    }
}
