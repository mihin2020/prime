<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Requests;

use App\Modules\Site\Enums\OrganizationType;
use App\Modules\Site\Enums\QuoteNeed;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Demande de devis en 4 étapes (CRM-01). */
class StoreQuoteRequest extends FormRequest
{
    public const ROLES = ['Président(e) ou dirigeant(e)', 'Gestionnaire ou comptable', 'Responsable RH ou formation', 'Pharmacien(ne) titulaire', 'Autre'];

    /** Champs de chaque étape, pour revenir à la première étape en erreur côté interface. */
    public const STEPS = [
        1 => ['organization_name', 'organization_type', 'location', 'participants', 'sites'],
        2 => ['needs', 'formula_slug', 'items', 'objectives', 'calendar_constraints'],
        3 => ['contact_name', 'contact_role', 'contact_phone', 'contact_email'],
        4 => ['meeting_mode', 'meeting_at', 'consent'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $slug = 'regex:/^[a-z0-9][a-z0-9-]{0,159}$/';

        return [
            'organization_name' => ['required', 'string', 'max:190'],
            'organization_type' => ['required', Rule::enum(OrganizationType::class)],
            'location' => ['required', 'string', 'max:160'],
            'participants' => ['required', 'integer', 'min:1', 'max:10000'],
            'sites' => ['nullable', 'integer', 'min:1', 'max:1000'],

            'needs' => ['required', 'array', 'min:1'],
            'needs.*' => [Rule::enum(QuoteNeed::class)],
            'formula_slug' => ['nullable', 'string', $slug],
            'items' => ['nullable', 'array', 'max:20'],
            'items.*' => ['string', $slug],
            'objectives' => ['nullable', 'string', 'max:3000'],
            'calendar_constraints' => ['nullable', 'string', 'max:500'],

            'contact_name' => ['required', 'string', 'max:160'],
            'contact_role' => ['required', Rule::in(self::ROLES)],
            'contact_phone' => ['required', 'string', 'max:40', 'regex:/^[0-9+().\s-]{8,40}$/'],
            'contact_email' => ['required', 'email', 'max:190'],

            'meeting_mode' => ['required', Rule::in(['online', 'onsite'])],
            'meeting_at' => ['required', 'date_format:Y-m-d H:i', 'after:now', 'before:+60 days'],
            'consent' => ['accepted'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'organization_name' => 'nom de l’organisation', 'organization_type' => 'type d’organisation',
            'location' => 'pays et ville', 'participants' => 'nombre de personnes à former', 'sites' => 'nombre de sites',
            'needs' => 'besoins', 'objectives' => 'objectifs', 'calendar_constraints' => 'contraintes de calendrier',
            'contact_name' => 'nom et prénom', 'contact_role' => 'fonction', 'contact_phone' => 'téléphone WhatsApp',
            'contact_email' => 'e-mail', 'meeting_mode' => 'modalité de l’entretien', 'meeting_at' => 'créneau', 'consent' => 'accord',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'needs.required' => 'Cochez au moins un besoin.',
            'contact_phone.regex' => 'Le numéro WhatsApp n’est pas valide.',
            'meeting_at.required' => 'Choisissez un créneau pour l’entretien de cadrage.',
            'meeting_at.after' => 'Choisissez un créneau à venir.',
            'consent.accepted' => 'Merci d’accepter d’être recontacté(e) pour traiter votre demande.',
        ];
    }
}
