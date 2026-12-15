<?php

declare(strict_types=1);

namespace App\Modules\Metier\Http\Controllers\Admin;

use App\Modules\Metier\Enums\DiagnosticStatus;
use App\Modules\Metier\Models\Diagnostic;
use App\Modules\Metier\Models\DiagnosticEvaluator;
use App\Modules\Metier\Models\DiagnosticTemplate;
use App\Modules\Metier\Services\Reports;
use App\Modules\Metier\Services\ScoreCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

/** Diagnostic 360° (CDC §16.3) : modèles par secteur, diagnostics, évaluateurs, restitution. */
class DiagnosticController
{
    private const KEY = ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/'];

    public function templateCreate(): Response
    {
        return Inertia::render('Admin/Metier/TemplateForm', ['template' => null]);
    }

    public function templateEdit(DiagnosticTemplate $template): Response
    {
        return Inertia::render('Admin/Metier/TemplateForm', ['template' => [
            'ulid' => $template->ulid, 'name' => $template->name, 'sector' => $template->sector, 'description' => $template->description,
            'dimensions' => $template->dimensions, 'open_questions' => $template->open_questions ?? [],
        ]]);
    }

    public function templateStore(Request $request): RedirectResponse
    {
        DiagnosticTemplate::query()->create($this->validated($request));

        return redirect()->route('admin.metier.index', ['onglet' => 'diagnostic'])->with('success', 'Modèle de diagnostic créé.');
    }

    public function templateUpdate(Request $request, DiagnosticTemplate $template): RedirectResponse
    {
        $template->update($this->validated($request));

        return redirect()->route('admin.metier.index', ['onglet' => 'diagnostic'])->with('success', 'Modèle enregistré (les diagnostics existants gardent leur version).');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'sector' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'dimensions' => ['required', 'array', 'min:1', 'max:12'],
            'dimensions.*.key' => self::KEY,
            'dimensions.*.label' => ['required', 'string', 'max:160'],
            'dimensions.*.weight' => ['required', 'numeric', 'min:0.1', 'max:10'],
            'dimensions.*.criteria' => ['required', 'array', 'min:1', 'max:20'],
            'dimensions.*.criteria.*.key' => self::KEY,
            'dimensions.*.criteria.*.label' => ['required', 'string', 'max:255'],
            'open_questions' => ['nullable', 'array', 'max:10'],
            'open_questions.*' => ['required', 'string', 'max:255'],
        ]);
        $data['open_questions'] = array_values($data['open_questions'] ?? []);

        return $data;
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'template_id' => ['required', 'exists:diagnostic_templates,id'],
            'title' => ['required', 'string', 'max:190'],
            'client_name' => ['nullable', 'string', 'max:190'],
            'organization_id' => ['nullable', 'integer', 'min:1'],
            'mission_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $template = DiagnosticTemplate::query()->findOrFail($data['template_id']);
        $diagnostic = Diagnostic::query()->create($data + [
            'template_snapshot' => ['name' => $template->name, 'dimensions' => $template->dimensions, 'open_questions' => $template->open_questions ?? []],
            'status' => DiagnosticStatus::Draft,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('admin.metier.diagnostics.show', $diagnostic)->with('success', 'Diagnostic créé : ajoutez les évaluateurs.');
    }

    public function show(Diagnostic $diagnostic): Response
    {
        $diagnostic->load(['evaluators', 'responses']);
        $result = ScoreCalculator::diagnostic($diagnostic->template_snapshot, $diagnostic->responses);
        $open = [];
        foreach ($diagnostic->template_snapshot['open_questions'] ?? [] as $i => $q) {
            $open[] = ['question' => $q, 'answers' => $diagnostic->responses->map(fn ($r) => $r->answers[$i] ?? null)->filter()->values()->all()];
        }

        return Inertia::render('Admin/Metier/DiagnosticShow', [
            'diagnostic' => [
                'ulid' => $diagnostic->ulid, 'title' => $diagnostic->title, 'client_name' => $diagnostic->client_name,
                'status' => $diagnostic->status->value, 'status_label' => $diagnostic->status->label(), 'status_tone' => $diagnostic->status->tone(),
                'completed_at' => $diagnostic->completed_at?->toDateString(),
            ],
            'evaluators' => $diagnostic->evaluators->map(fn (DiagnosticEvaluator $e) => [
                'ulid' => $e->ulid, 'name' => $e->name, 'email' => $e->email, 'kind' => $e->kind, 'responded' => $e->responded_at !== null,
                'link' => $e->responded_at ? null : URL::signedRoute('metier.evaluation.show', ['evaluator' => $e->ulid]),
            ])->values(),
            'result' => $result,
            'open_answers' => $open,
            'recommendations' => $diagnostic->recommendations ?? ScoreCalculator::recommendations($result),
        ]);
    }

    public function addEvaluator(Request $request, Diagnostic $diagnostic): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['nullable', 'email', 'max:190'],
            'kind' => ['required', 'in:internal,external'],
        ]);
        $diagnostic->evaluators()->create($data);
        if ($diagnostic->status === DiagnosticStatus::Draft) {
            $diagnostic->update(['status' => DiagnosticStatus::Collecting]);
        }

        return back()->with('success', 'Évaluateur ajouté : copiez son lien de réponse.');
    }

    public function removeEvaluator(DiagnosticEvaluator $evaluator): RedirectResponse
    {
        $evaluator->delete();

        return back()->with('success', 'Évaluateur retiré.');
    }

    public function complete(Request $request, Diagnostic $diagnostic): RedirectResponse
    {
        $diagnostic->load('responses');
        $recommendations = $request->has('recommendations')
            ? array_values(array_filter((array) $request->validate(['recommendations' => ['array', 'max:30'], 'recommendations.*' => ['nullable', 'string', 'max:1000']])['recommendations']))
            : ScoreCalculator::recommendations(ScoreCalculator::diagnostic($diagnostic->template_snapshot, $diagnostic->responses));
        $diagnostic->update(['status' => DiagnosticStatus::Completed, 'completed_at' => now(), 'recommendations' => $recommendations]);

        return back()->with('success', 'Diagnostic finalisé.');
    }

    public function pdf(Diagnostic $diagnostic)
    {
        return Reports::diagnostic($diagnostic)->stream('diagnostic-360-'.$diagnostic->ulid.'.pdf');
    }
}
