<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\Programmes\Enums\CohortStatus;
use App\Modules\Programmes\Enums\ProgrammeStatus;
use App\Modules\Programmes\Http\Requests\ProgrammeRequest;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Models\Programme;
use App\Modules\Programmes\Services\ProgrammePresenter;
use App\Modules\Programmes\Services\SlotFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/** Administration des programmes certifiants et liste des cohortes (maquette AdminCohortes). */
class ProgrammeController
{
    private const TABS = [
        'a-venir' => [CohortStatus::Draft, CohortStatus::Open, CohortStatus::Full],
        'en-cours' => [CohortStatus::Running],
        'terminees' => [CohortStatus::Completed],
    ];

    private const TRASH = 'corbeille';

    public function index(Request $request): Response
    {
        $asked = (string) $request->query('onglet');
        $tab = array_key_exists($asked, self::TABS) || $asked === self::TRASH ? $asked : 'a-venir';
        $trash = $tab === self::TRASH;
        $values = fn (string $t) => array_map(fn (CohortStatus $s) => $s->value, self::TABS[$t]);

        $cohorts = ($trash ? Cohort::onlyTrashed() : Cohort::query()->whereIn('status', $values($tab)))
            ->with(['programme' => fn ($q) => $q->withTrashed(), 'slots'])->withSeatsTaken()
            ->orderBy('starts_on')->get();

        $counts = collect(self::TABS)->map(fn ($v, $t) => Cohort::query()->whereIn('status', $values($t))->count())
            ->put(self::TRASH, Cohort::onlyTrashed()->count() + Programme::onlyTrashed()->count());

        $programmes = ($trash ? Programme::onlyTrashed() : Programme::query())->withCount('cohorts')->orderBy('position')->orderBy('title')->get();

        return Inertia::render('Admin/Programmes/Index', [
            'tab' => $tab,
            'counts' => $counts,
            'cohorts' => $cohorts->map(fn (Cohort $c) => [
                'ulid' => $c->ulid,
                'name' => $c->name,
                'programme' => $c->programme->title,
                'starts_on' => $c->starts_on->format('Y-m-d'),
                'ends_on' => $c->ends_on->format('Y-m-d'),
                'slots_short' => SlotFormatter::short($c->slots),
                'seats_taken' => $c->seatsTaken(),
                'capacity' => $c->capacity,
                'status_label' => $c->status->label(),
                'status_tone' => $c->status->tone(),
            ])->values(),
            'programmes' => $programmes->map(fn (Programme $p) => [
                'ulid' => $p->ulid,
                'title' => $p->title,
                'slug' => $p->slug,
                'status' => $p->status->value,
                'status_label' => $p->status->label(),
                'is_featured' => $p->is_featured,
                'price_label' => ProgrammePresenter::priceLabel($p->price),
                'cohorts_count' => $p->cohorts_count,
            ])->values(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Programmes/ProgrammeForm', [
            'programme' => null,
            'instructorOptions' => $this->instructorOptions(),
            'statuses' => $this->statuses(),
        ]);
    }

    public function store(ProgrammeRequest $request): RedirectResponse
    {
        $programme = new Programme;
        $this->save($programme, $request);
        activity('programmes')->causedBy($request->user())->performedOn($programme)->log('programme.created');

        return redirect()->route('admin.programmes.edit', $programme)->with('success', 'Programme créé. Ajoutez maintenant une cohorte.');
    }

    public function edit(Programme $programme): Response
    {
        $programme->load(['instructors', 'cohorts' => fn ($q) => $q->with('slots')->withSeatsTaken()->orderBy('starts_on')]);

        return Inertia::render('Admin/Programmes/ProgrammeForm', [
            'programme' => [
                'ulid' => $programme->ulid,
                'title' => $programme->title,
                'slug' => $programme->slug,
                'badge' => $programme->badge,
                'color' => $programme->color,
                'subtitle' => $programme->subtitle,
                'sectors' => $programme->sectors ?? [],
                'outcomes' => $programme->outcomes ?? [],
                'weekly_content' => $programme->weekly_content ?? [],
                'compliance' => $programme->compliance,
                'tools' => $programme->tools ?? [],
                'prerequisites' => $programme->prerequisites,
                'visual_url' => $programme->visual_path ? Storage::disk('public')->url($programme->visual_path) : null,
                'price' => $programme->price,
                'status' => $programme->status->value,
                'is_featured' => $programme->is_featured,
                'position' => $programme->position,
                'instructors' => $programme->instructors->pluck('ulid')->values(),
                'public_url' => route('programmes.show', $programme->slug),
                'cohorts' => $programme->cohorts->map(fn (Cohort $c) => [
                    'ulid' => $c->ulid,
                    'name' => $c->name,
                    'starts_on' => $c->starts_on->format('Y-m-d'),
                    'ends_on' => $c->ends_on->format('Y-m-d'),
                    'slots_short' => SlotFormatter::short($c->slots),
                    'seats_taken' => $c->seatsTaken(),
                    'status_label' => $c->status->label(),
                    'status_tone' => $c->status->tone(),
                ])->values(),
            ],
            'instructorOptions' => $this->instructorOptions(),
            'statuses' => $this->statuses(),
        ]);
    }

    public function update(ProgrammeRequest $request, Programme $programme): RedirectResponse
    {
        $this->save($programme, $request);
        activity('programmes')->causedBy($request->user())->performedOn($programme)->log('programme.updated');

        return back()->with('success', 'Programme enregistré.');
    }

    /** Mise à la corbeille du programme et de ses cohortes (réversible). */
    public function destroy(Request $request, Programme $programme): RedirectResponse
    {
        DB::transaction(function () use ($programme): void {
            $at = now()->startOfSecond();
            $programme->cohorts()->update(['deleted_at' => $at]);
            $programme->forceFill(['deleted_at' => $at])->save();
        });
        activity('programmes')->causedBy($request->user())->performedOn($programme)->log('programme.deleted');

        return redirect()->route('admin.programmes.index')->with('success', "Programme « {$programme->title} » mis à la corbeille avec ses cohortes.");
    }

    /** Restaure le programme et les cohortes supprimées en même temps que lui. */
    public function restore(Request $request, Programme $programme): RedirectResponse
    {
        DB::transaction(function () use ($programme): void {
            $programme->cohorts()->onlyTrashed()->where('deleted_at', $programme->deleted_at)->update(['deleted_at' => null]);
            $programme->restore();
        });
        activity('programmes')->causedBy($request->user())->performedOn($programme)->log('programme.restored');

        return back()->with('success', "Programme « {$programme->title} » restauré.");
    }

    private function save(Programme $programme, ProgrammeRequest $request): void
    {
        $data = collect($request->validated())->except(['visual', 'instructors'])->all();
        $data['position'] ??= 0;
        $programme->fill($data);

        if ($request->hasFile('visual')) {
            if ($programme->visual_path) {
                Storage::disk('public')->delete($programme->visual_path);
            }
            $programme->visual_path = $request->file('visual')->store('programmes', 'public');
        }
        $programme->save();

        $ids = User::query()->whereIn('ulid', $request->validated('instructors', []))->pluck('id');
        $programme->instructors()->sync($ids);
    }

    /** @return list<array{value: string, label: string}> */
    private function instructorOptions(): array
    {
        return User::role('instructor')->orderBy('name')->get(['id', 'ulid', 'name', 'email'])
            ->map(fn (User $u) => ['value' => $u->ulid, 'label' => $u->name.' ('.$u->email.')'])->values()->all();
    }

    /** @return list<array{value: string, label: string}> */
    private function statuses(): array
    {
        return array_map(fn (ProgrammeStatus $s) => ['value' => $s->value, 'label' => $s->label()], ProgrammeStatus::cases());
    }
}
