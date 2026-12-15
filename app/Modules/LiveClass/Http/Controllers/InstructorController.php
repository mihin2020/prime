<?php

declare(strict_types=1);

namespace App\Modules\LiveClass\Http\Controllers;

use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Models\CohortSession;
use App\Modules\Programmes\Services\ProgrammePresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Espace formateur : séances en direct des cohortes dont je suis formateur (lecture seule). */
class InstructorController
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $cohortIds = Cohort::query()->whereHas('programme', fn (Builder $q) => $q->taughtBy($user))->pluck('id');

        $base = fn () => CohortSession::query()->whereIn('cohort_id', $cohortIds)->counted()->with('cohort.programme');
        $row = fn (CohortSession $s) => [
            'ulid' => $s->ulid,
            'number' => $s->number,
            'title' => $s->title,
            'starts_at' => ProgrammePresenter::iso($s->starts_at),
            'ends_at' => ProgrammePresenter::iso($s->ends_at),
            'programme' => $s->cohort->programme->title,
            'cohort' => $s->cohort->name,
            'cohort_ulid' => $s->cohort->ulid,
            'meeting_url' => $s->effectiveMeetingUrl(),
            'recording_url' => $s->recording_url,
            'joinable' => $s->isJoinable(),
        ];

        return Inertia::render('Formateur/Live/Index', [
            'upcoming' => $base()->where('ends_at', '>=', now())->orderBy('starts_at')->limit(30)->get()->map($row)->values(),
            'past' => $base()->where('ends_at', '<', now())->orderByDesc('starts_at')->limit(15)->get()->map($row)->values(),
        ]);
    }
}
