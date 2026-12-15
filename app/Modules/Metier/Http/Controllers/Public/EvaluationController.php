<?php

declare(strict_types=1);

namespace App\Modules\Metier\Http\Controllers\Public;

use App\Modules\Metier\Models\DiagnosticEvaluator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Réponse à un diagnostic 360° par lien signé. La réponse enregistrée n'est reliée à aucun
 * évaluateur : seul le fait d'avoir répondu (responded_at) est conservé.
 */
class EvaluationController
{
    public function show(DiagnosticEvaluator $evaluator): Response
    {
        $evaluator->load('diagnostic');
        $snap = $evaluator->diagnostic->template_snapshot;

        return Inertia::render('Public/Metier/Evaluation', [
            'title' => $evaluator->diagnostic->title,
            'client_name' => $evaluator->diagnostic->client_name,
            'kind' => $evaluator->kind,
            'already' => $evaluator->responded_at !== null,
            'dimensions' => $snap['dimensions'],
            'open_questions' => $snap['open_questions'] ?? [],
            'submit_url' => URL::signedRoute('metier.evaluation.store', ['evaluator' => $evaluator->ulid]),
        ]);
    }

    public function store(Request $request, DiagnosticEvaluator $evaluator): RedirectResponse
    {
        $evaluator->load('diagnostic');
        abort_if($evaluator->diagnostic->status->value === 'completed', 403, 'Ce diagnostic est clos.');

        $criteria = collect($evaluator->diagnostic->template_snapshot['dimensions'])->flatMap(fn ($d) => collect($d['criteria'])->pluck('key'))->all();
        $rules = ['scores' => ['required', 'array'], 'answers' => ['nullable', 'array', 'max:10'], 'answers.*' => ['nullable', 'string', 'max:2000']];
        foreach ($criteria as $key) {
            $rules['scores.'.$key] = ['required', 'integer', 'between:1,5'];
        }
        $data = $request->validate($rules);

        DB::transaction(function () use ($evaluator, $data, $criteria): void {
            $locked = DiagnosticEvaluator::query()->lockForUpdate()->findOrFail($evaluator->id);
            abort_if($locked->responded_at !== null, 409, 'Vous avez déjà répondu avec ce lien.');
            $evaluator->diagnostic->responses()->create([
                'kind' => $locked->kind,
                'scores' => collect($data['scores'])->only($criteria)->map(fn ($v) => (int) $v)->all(),
                'answers' => array_values($data['answers'] ?? []),
            ]);
            $locked->update(['responded_at' => now()]);
        });

        return redirect(URL::signedRoute('metier.evaluation.show', ['evaluator' => $evaluator->ulid]))->with('success', 'Merci : votre évaluation est enregistrée de façon anonyme.');
    }
}
