<?php

declare(strict_types=1);

namespace App\Modules\Metier\Http\Controllers\Admin;

use App\Modules\Metier\Enums\VisitStatus;
use App\Modules\Metier\Models\MysteryPhoto;
use App\Modules\Metier\Models\MysteryVisit;
use App\Modules\Metier\Services\ScoreCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Saisie mobile d'une visite mystère par son évaluateur (maquette VisiteMobile). */
class VisitFieldController
{
    private function authorizeVisit(Request $request, MysteryVisit $visit): void
    {
        $user = $request->user();
        abort_unless($visit->evaluator_id === $user->id || $user->hasRole('super-admin') || $user->can('metier.mystery.manage'), 403);
    }

    public function show(Request $request, MysteryVisit $visit): Response
    {
        $this->authorizeVisit($request, $visit);
        $visit->load('photos');

        return Inertia::render('Public/Metier/VisiteMobile', [
            'visit' => [
                'ulid' => $visit->ulid, 'site_name' => $visit->site_name, 'visit_date' => $visit->visit_date->toDateString(),
                'status' => $visit->status->value, 'editable' => $visit->status !== VisitStatus::Submitted,
                'sections' => $visit->grid_snapshot['sections'], 'answers' => $visit->answers ?? [], 'general_comment' => $visit->general_comment,
                'photos' => $visit->photos->map(fn ($p) => ['ulid' => $p->ulid, 'criterion_key' => $p->criterion_key, 'url' => route('metier.photos.show', $p)])->values(),
            ],
        ]);
    }

    /** @return array<string, array{note: ?int, comment: ?string}> */
    private function cleanAnswers(Request $request, MysteryVisit $visit): array
    {
        $data = $request->validate([
            'answers' => ['nullable', 'array'],
            'answers.*.note' => ['nullable', 'integer', 'between:0,5'],
            'answers.*.comment' => ['nullable', 'string', 'max:1000'],
            'general_comment' => ['nullable', 'string', 'max:3000'],
        ]);
        $keys = collect($visit->grid_snapshot['sections'])->flatMap(fn ($s) => collect($s['criteria'])->pluck('key'))->all();
        $answers = collect($data['answers'] ?? [])->only($keys)->map(fn ($a) => ['note' => isset($a['note']) ? (int) $a['note'] : null, 'comment' => $a['comment'] ?? null])->all();
        $request->merge(['_clean_comment' => $data['general_comment'] ?? null]);

        return $answers;
    }

    /** Sauvegarde en brouillon. */
    public function save(Request $request, MysteryVisit $visit): RedirectResponse
    {
        $this->authorizeVisit($request, $visit);
        abort_if($visit->status === VisitStatus::Submitted, 403, 'Visite déjà soumise.');
        $answers = $this->cleanAnswers($request, $visit);
        $visit->update(['answers' => $answers, 'general_comment' => $request->input('_clean_comment'), 'status' => VisitStatus::Draft]);

        return back()->with('success', 'Brouillon enregistré.');
    }

    public function submit(Request $request, MysteryVisit $visit): RedirectResponse
    {
        $this->authorizeVisit($request, $visit);
        abort_if($visit->status === VisitStatus::Submitted, 403, 'Visite déjà soumise.');
        $answers = $this->cleanAnswers($request, $visit);
        foreach ($visit->grid_snapshot['sections'] as $s) {
            foreach ($s['criteria'] as $c) {
                if (($answers[$c['key']]['note'] ?? null) === null) {
                    return back()->withErrors(['answers' => 'Notez tous les critères avant de soumettre : « '.$c['label'].' » manque.']);
                }
            }
        }
        $score = ScoreCalculator::mystery($visit->grid_snapshot['sections'], $answers);
        $visit->update([
            'answers' => $answers, 'general_comment' => $request->input('_clean_comment'), 'status' => VisitStatus::Submitted, 'submitted_at' => now(),
            'score_global' => $score['global'], 'section_scores' => $score['sections'],
        ]);

        return redirect()->route('admin.metier.visits.show', $visit)->with('success', 'Visite soumise : score global '.number_format((float) $score['global'], 1, ',', '').' %.');
    }

    public function uploadPhoto(Request $request, MysteryVisit $visit): RedirectResponse
    {
        $this->authorizeVisit($request, $visit);
        abort_if($visit->status === VisitStatus::Submitted, 403, 'Visite déjà soumise.');
        // « mimes » contrôle le type réel du contenu, pas l'extension déclarée.
        $data = $request->validate([
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
            'criterion_key' => ['nullable', 'string', 'max:40'],
        ]);
        $file = $data['photo'];
        $path = $file->storeAs('metier/visites/'.$visit->ulid, Str::ulid().'.'.$file->guessExtension(), 'local');
        $visit->photos()->create(['criterion_key' => $data['criterion_key'] ?? null, 'path' => $path, 'original_name' => Str::limit($file->getClientOriginalName(), 180, '')]);

        return back()->with('success', 'Photo ajoutée.');
    }

    public function destroyPhoto(Request $request, MysteryPhoto $photo): RedirectResponse
    {
        $photo->load('visit');
        $this->authorizeVisit($request, $photo->visit);
        abort_if($photo->visit->status === VisitStatus::Submitted, 403);
        Storage::disk('local')->delete($photo->path);
        $photo->delete();

        return back()->with('success', 'Photo supprimée.');
    }

    public function photo(Request $request, MysteryPhoto $photo): StreamedResponse
    {
        $photo->load('visit');
        $this->authorizeVisit($request, $photo->visit);

        return Storage::disk('local')->response($photo->path);
    }
}
