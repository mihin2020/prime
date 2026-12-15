<?php

declare(strict_types=1);

namespace App\Modules\Metier\Http\Controllers\Public;

use App\Modules\Metier\Enums\SurveyStatus;
use App\Modules\Metier\Models\SurveyInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Collecte publique : un lien signé = une seule réponse (anti-doublon verrouillé en base). */
class SurveyPublicController
{
    public function show(SurveyInvitation $invitation): Response
    {
        $invitation->load('survey');
        $survey = $invitation->survey;

        return Inertia::render('Public/Metier/Enquete', [
            'title' => $survey->title, 'description' => $survey->description, 'anonymous' => $survey->anonymous,
            'questions' => $survey->questions,
            'state' => $invitation->used_at !== null ? 'used' : ($survey->status === SurveyStatus::Open ? 'open' : 'closed'),
            'submit_url' => URL::signedRoute('metier.survey.store', ['invitation' => $invitation->ulid]),
        ]);
    }

    public function store(Request $request, SurveyInvitation $invitation): RedirectResponse
    {
        $invitation->load('survey');
        $survey = $invitation->survey;
        abort_unless($survey->status === SurveyStatus::Open, 403, 'Cette enquête n’est pas ouverte.');

        $rules = ['respondent' => ['nullable', 'string', 'max:190'], 'answers' => ['nullable', 'array']];
        foreach ($survey->questions as $q) {
            $base = ! empty($q['required']) ? ['required'] : ['nullable'];
            $rules['answers.'.$q['key']] = match ($q['type']) {
                'rating' => [...$base, 'integer', 'between:1,5'],
                'choice' => [...$base, 'string', Rule::in($q['options'] ?? [])],
                default => [...$base, 'string', 'max:2000'],
            };
        }
        $data = $request->validate($rules);
        $answers = collect($data['answers'] ?? [])->only(collect($survey->questions)->pluck('key')->all())->filter(fn ($v) => $v !== null && $v !== '')->all();

        DB::transaction(function () use ($invitation, $survey, $answers, $data): void {
            $locked = SurveyInvitation::query()->lockForUpdate()->findOrFail($invitation->id);
            abort_if($locked->used_at !== null, 409, 'Ce lien a déjà servi : une seule réponse par lien.');
            $locked->update(['used_at' => now()]);
            // Enquête anonyme : aucun lien entre la réponse et l'invitation.
            $survey->responses()->create([
                'invitation_id' => $survey->anonymous ? null : $locked->id,
                'respondent' => $survey->anonymous ? null : ($data['respondent'] ?? $locked->label),
                'answers' => $answers,
            ]);
        });

        return redirect(URL::signedRoute('metier.survey.show', ['invitation' => $invitation->ulid]))->with('success', 'Merci pour votre réponse.');
    }
}
