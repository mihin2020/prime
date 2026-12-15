<?php

declare(strict_types=1);

namespace App\Modules\Metier\Http\Controllers\Admin;

use App\Modules\Metier\Enums\SurveyStatus;
use App\Modules\Metier\Models\ImpactIndicator;
use App\Modules\Metier\Models\Survey;
use App\Modules\Metier\Services\SurveyResults;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

/** Enquêtes (constructeur, collecte, résultats, avant/après, CSV) et indicateurs d'impact (CDC §16.8). */
class SurveyController
{
    private const KEY = ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/'];

    public function create(): Response
    {
        return Inertia::render('Admin/Metier/SurveyForm', ['survey' => null, 'others' => $this->others(null)]);
    }

    public function edit(Survey $survey): Response
    {
        return Inertia::render('Admin/Metier/SurveyForm', [
            'survey' => ['ulid' => $survey->ulid, 'title' => $survey->title, 'description' => $survey->description, 'anonymous' => $survey->anonymous, 'questions' => $survey->questions, 'before_survey_id' => $survey->before_survey_id],
            'others' => $this->others($survey),
        ]);
    }

    /** @return array<int, array{id: int, title: string}> */
    private function others(?Survey $except): array
    {
        return Survey::query()->when($except, fn ($q) => $q->where('id', '!=', $except->id))->orderBy('title')->get(['id', 'title'])->map(fn ($s) => ['id' => $s->id, 'title' => $s->title])->all();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:2000'],
            'anonymous' => ['required', 'boolean'],
            'before_survey_id' => ['nullable', 'exists:surveys,id'],
            'questions' => ['required', 'array', 'min:1', 'max:40'],
            'questions.*.key' => self::KEY,
            'questions.*.type' => ['required', 'in:rating,choice,text'],
            'questions.*.label' => ['required', 'string', 'max:255'],
            'questions.*.required' => ['nullable', 'boolean'],
            'questions.*.options' => ['nullable', 'array', 'max:12'],
            'questions.*.options.*' => ['required', 'string', 'max:120'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $survey = Survey::query()->create($this->validated($request) + ['status' => SurveyStatus::Draft]);

        return redirect()->route('admin.metier.surveys.show', $survey)->with('success', 'Enquête créée.');
    }

    public function update(Request $request, Survey $survey): RedirectResponse
    {
        if ($survey->responses()->exists()) {
            return back()->withErrors(['title' => 'Des réponses existent déjà : les questions ne peuvent plus être modifiées.']);
        }
        $survey->update($this->validated($request));

        return redirect()->route('admin.metier.surveys.show', $survey)->with('success', 'Enquête enregistrée.');
    }

    public function show(Survey $survey): Response
    {
        $survey->load('invitations');

        return Inertia::render('Admin/Metier/SurveyShow', [
            'survey' => ['ulid' => $survey->ulid, 'title' => $survey->title, 'anonymous' => $survey->anonymous, 'status' => $survey->status->value, 'status_label' => $survey->status->label(), 'status_tone' => $survey->status->tone()],
            'results' => SurveyResults::aggregate($survey),
            'comparison' => SurveyResults::compare($survey),
            'invitations' => $survey->invitations->sortByDesc('id')->take(200)->map(fn ($i) => [
                'ulid' => $i->ulid, 'label' => $i->label, 'used' => $i->used_at !== null,
                'link' => $i->used_at ? null : URL::signedRoute('metier.survey.show', ['invitation' => $i->ulid]),
            ])->values(),
        ]);
    }

    public function status(Request $request, Survey $survey): RedirectResponse
    {
        $survey->update(['status' => SurveyStatus::from($request->validate(['status' => ['required', 'in:draft,open,closed']])['status'])]);

        return back()->with('success', 'Statut mis à jour.');
    }

    /** Génère des liens d'invitation à usage unique. */
    public function invite(Request $request, Survey $survey): RedirectResponse
    {
        $data = $request->validate(['count' => ['required', 'integer', 'between:1,200'], 'label' => ['nullable', 'string', 'max:190']]);
        for ($i = 1; $i <= $data['count']; $i++) {
            $survey->invitations()->create(['label' => $data['label'] ? ($data['count'] > 1 ? $data['label'].' #'.$i : $data['label']) : null]);
        }

        return back()->with('success', $data['count'].' lien(s) généré(s).');
    }

    public function export(Survey $survey)
    {
        return response(SurveyResults::csv($survey), 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="enquete-'.$survey->ulid.'.csv"']);
    }

    // ---- Indicateurs d'impact ------------------------------------------------------------------

    public function indicatorStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'], 'unit' => ['nullable', 'string', 'max:40'],
            'baseline' => ['required', 'numeric'], 'target' => ['required', 'numeric'],
            'organization_id' => ['nullable', 'integer', 'min:1'], 'mission_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $indicator = ImpactIndicator::query()->create($data);

        return redirect()->route('admin.metier.indicators.show', $indicator)->with('success', 'Indicateur créé.');
    }

    public function indicatorShow(ImpactIndicator $indicator): Response
    {
        $indicator->load('measurements');

        return Inertia::render('Admin/Metier/IndicatorShow', ['indicator' => [
            'ulid' => $indicator->ulid, 'name' => $indicator->name, 'unit' => $indicator->unit, 'baseline' => $indicator->baseline, 'target' => $indicator->target,
            'measurements' => $indicator->measurements->sortBy('measured_on')->map(fn ($m) => ['date' => $m->measured_on->toDateString(), 'value' => $m->value, 'note' => $m->note])->values(),
        ]]);
    }

    public function measure(Request $request, ImpactIndicator $indicator): RedirectResponse
    {
        $indicator->measurements()->create($request->validate(['measured_on' => ['required', 'date'], 'value' => ['required', 'numeric'], 'note' => ['nullable', 'string', 'max:255']]));

        return back()->with('success', 'Mesure enregistrée.');
    }
}
