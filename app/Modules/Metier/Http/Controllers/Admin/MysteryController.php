<?php

declare(strict_types=1);

namespace App\Modules\Metier\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\Metier\Enums\VisitStatus;
use App\Modules\Metier\Models\MysteryGrid;
use App\Modules\Metier\Models\MysteryVisit;
use App\Modules\Metier\Services\Reports;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/** Visite mystère (CDC §16.4) : grilles, planification, résultats, comparaison, rapport. */
class MysteryController
{
    private const KEY = ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/'];

    public function gridCreate(): Response
    {
        return Inertia::render('Admin/Metier/GridForm', ['grid' => null]);
    }

    public function gridEdit(MysteryGrid $grid): Response
    {
        return Inertia::render('Admin/Metier/GridForm', ['grid' => ['ulid' => $grid->ulid, 'name' => $grid->name, 'sector' => $grid->sector, 'sections' => $grid->sections]]);
    }

    public function gridStore(Request $request): RedirectResponse
    {
        MysteryGrid::query()->create($this->validatedGrid($request));

        return redirect()->route('admin.metier.index', ['onglet' => 'mystere'])->with('success', 'Grille créée.');
    }

    public function gridUpdate(Request $request, MysteryGrid $grid): RedirectResponse
    {
        $grid->update($this->validatedGrid($request));

        return redirect()->route('admin.metier.index', ['onglet' => 'mystere'])->with('success', 'Grille enregistrée (les visites existantes gardent leur version).');
    }

    /** @return array<string, mixed> */
    private function validatedGrid(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'sector' => ['nullable', 'string', 'max:120'],
            'sections' => ['required', 'array', 'min:1', 'max:15'],
            'sections.*.key' => self::KEY,
            'sections.*.label' => ['required', 'string', 'max:160'],
            'sections.*.weight' => ['required', 'numeric', 'min:0.1', 'max:10'],
            'sections.*.criteria' => ['required', 'array', 'min:1', 'max:25'],
            'sections.*.criteria.*.key' => self::KEY,
            'sections.*.criteria.*.label' => ['required', 'string', 'max:255'],
            'sections.*.criteria.*.weight' => ['required', 'numeric', 'min:0.1', 'max:10'],
            'sections.*.criteria.*.proof' => ['nullable', 'boolean'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'grid_id' => ['required', 'exists:mystery_grids,id'],
            'site_name' => ['required', 'string', 'max:190'],
            'site_address' => ['nullable', 'string', 'max:255'],
            'visit_date' => ['required', 'date'],
            'evaluator_id' => ['required', 'exists:users,id'],
            'organization_id' => ['nullable', 'integer', 'min:1'],
            'mission_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $grid = MysteryGrid::query()->findOrFail($data['grid_id']);
        $visit = MysteryVisit::query()->create($data + ['status' => VisitStatus::Planned, 'grid_snapshot' => ['name' => $grid->name, 'sections' => $grid->sections]]);

        return redirect()->route('admin.metier.visits.show', $visit)->with('success', 'Visite planifiée.');
    }

    public function show(MysteryVisit $visit): Response
    {
        $visit->load(['photos', 'evaluator']);
        $history = MysteryVisit::query()
            ->where('grid_id', $visit->grid_id)->where('site_name', $visit->site_name)->where('status', VisitStatus::Submitted->value)
            ->orderBy('visit_date')->get(['id', 'ulid', 'visit_date', 'score_global']);

        return Inertia::render('Admin/Metier/VisitShow', [
            'visit' => [
                'ulid' => $visit->ulid, 'site_name' => $visit->site_name, 'site_address' => $visit->site_address,
                'visit_date' => $visit->visit_date->toDateString(), 'status' => $visit->status->value, 'status_label' => $visit->status->label(), 'status_tone' => $visit->status->tone(),
                'evaluator' => $visit->evaluator?->name, 'score_global' => $visit->score_global, 'section_scores' => $visit->section_scores ?? [],
                'general_comment' => $visit->general_comment, 'sections' => $visit->grid_snapshot['sections'], 'answers' => $visit->answers ?? [],
                'photos' => $visit->photos->map(fn ($p) => ['ulid' => $p->ulid, 'criterion_key' => $p->criterion_key, 'url' => route('metier.photos.show', $p)])->values(),
            ],
            'history' => $history->map(fn ($h) => ['ulid' => $h->ulid, 'date' => $h->visit_date->toDateString(), 'score' => $h->score_global])->values(),
        ]);
    }

    public function destroy(MysteryVisit $visit): RedirectResponse
    {
        $visit->delete();

        return redirect()->route('admin.metier.index', ['onglet' => 'mystere'])->with('success', 'Visite supprimée.');
    }

    public function pdf(MysteryVisit $visit)
    {
        abort_unless($visit->status === VisitStatus::Submitted, 404);

        return Reports::visit($visit)->stream('visite-mystere-'.$visit->ulid.'.pdf');
    }

    /** @return Collection<int, User> */
    public static function evaluators()
    {
        return User::query()->role(['staff', 'super-admin'])->orderBy('name')->get(['id', 'name']);
    }
}
