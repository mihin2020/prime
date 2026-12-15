<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Http\Controllers\Admin;

use App\Modules\Programmes\Enums\CohortStatus;
use App\Modules\Programmes\Enums\FinalValidation;
use App\Modules\Programmes\Enums\InstallmentPlan;
use App\Modules\Programmes\Http\Requests\CohortRequest;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Models\Programme;
use App\Modules\Programmes\Services\CohortDashboard;
use App\Modules\Programmes\Services\SessionGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Gestion d'une cohorte : paramètres, créneaux, séances, inscrits, présence, QR code. */
class CohortController
{
    public function __construct(private readonly SessionGenerator $generator) {}

    public function create(Programme $programme): Response
    {
        return Inertia::render('Admin/Programmes/Cohort', [
            ...$this->options(),
            'programme' => ['ulid' => $programme->ulid, 'title' => $programme->title, 'price' => $programme->price],
            'dashboard' => null,
            'canManage' => true,
        ]);
    }

    public function store(CohortRequest $request, Programme $programme): RedirectResponse
    {
        $cohort = DB::transaction(function () use ($request, $programme): Cohort {
            $cohort = new Cohort([...$request->cohortData(), 'programme_id' => $programme->id]);
            $cohort->short_code = Cohort::uniqueShortCode($request->validated('short_code') ?: $programme->badge.' '.$request->validated('name'));
            $cohort->save();
            $this->syncCalendar($cohort, $request);

            return $cohort;
        });
        $count = $this->generator->generate($cohort);
        activity('programmes')->causedBy($request->user())->performedOn($cohort)->log('cohort.created');

        return redirect()->route('admin.programmes.cohorts.show', $cohort)->with('success', "Cohorte créée : {$count} séances générées.");
    }

    public function show(Request $request, Cohort $cohort, CohortDashboard $dashboard): Response
    {
        $cohort->load('programme');

        return Inertia::render('Admin/Programmes/Cohort', [
            ...$this->options(),
            'programme' => ['ulid' => $cohort->programme->ulid, 'title' => $cohort->programme->title, 'price' => $cohort->programme->price],
            'dashboard' => $dashboard->build($cohort, (string) $request->query('seance'), true),
            'canManage' => $request->user()->can('programmes.programme.manage'),
        ]);
    }

    public function update(CohortRequest $request, Cohort $cohort): RedirectResponse
    {
        DB::transaction(function () use ($request, $cohort): void {
            $cohort->fill($request->cohortData());
            if ($request->validated('short_code')) {
                $cohort->short_code = $request->validated('short_code');
            }
            $cohort->save();
            $this->syncCalendar($cohort, $request);
        });
        $count = $this->generator->generate($cohort->fresh());
        activity('programmes')->causedBy($request->user())->performedOn($cohort)->log('cohort.updated');

        return back()->with('success', "Cohorte enregistrée : {$count} séances au calendrier.");
    }

    /** Mise à la corbeille : réversible, inscriptions et présences conservées. */
    public function destroy(Request $request, Cohort $cohort): RedirectResponse
    {
        $cohort->delete();
        activity('programmes')->causedBy($request->user())->performedOn($cohort)->log('cohort.deleted');

        return redirect()->route('admin.programmes.index')->with('success', "Cohorte « {$cohort->name} » mise à la corbeille.");
    }

    public function restore(Request $request, Cohort $cohort): RedirectResponse
    {
        if ($cohort->programme()->doesntExist()) {
            return back()->with('error', 'Restaurez d’abord le programme de cette cohorte.');
        }
        $cohort->restore();
        activity('programmes')->causedBy($request->user())->performedOn($cohort)->log('cohort.restored');

        return back()->with('success', "Cohorte « {$cohort->name} » restaurée.");
    }

    public function generate(Request $request, Cohort $cohort): RedirectResponse
    {
        $count = $this->generator->generate($cohort);
        activity('programmes')->causedBy($request->user())->performedOn($cohort)->log('cohort.sessions_generated');

        return back()->with('success', "{$count} séances au calendrier.");
    }

    private function syncCalendar(Cohort $cohort, CohortRequest $request): void
    {
        $cohort->slots()->delete();
        foreach ($request->validated('slots', []) as $slot) {
            $cohort->slots()->create(['weekday' => (int) $slot['weekday'], 'starts_at' => $slot['starts_at'], 'ends_at' => $slot['ends_at']]);
        }
        $cohort->excludedDates()->delete();
        foreach (collect($request->validated('excluded_dates', []))->unique('date') as $d) {
            $cohort->excludedDates()->create(['date' => $d['date'], 'reason' => $d['reason'] ?? null]);
        }
        $cohort->unsetRelation('slots')->unsetRelation('excludedDates');
    }

    /** @return array<string, mixed> */
    private function options(): array
    {
        return [
            'statuses' => array_map(fn (CohortStatus $s) => ['value' => $s->value, 'label' => $s->label()], CohortStatus::cases()),
            'validations' => array_map(fn (FinalValidation $s) => ['value' => $s->value, 'label' => $s->label()], FinalValidation::cases()),
            'plans' => array_map(fn (InstallmentPlan $s) => ['value' => $s->value, 'label' => $s->label()], InstallmentPlan::cases()),
        ];
    }
}
