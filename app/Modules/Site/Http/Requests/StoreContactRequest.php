<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContactRequest extends FormRequest
{
    public const SUBJECTS = ['Question sur une formation', 'Partenariat', 'Facturation', 'Autre'];

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+().\s-]{6,40}$/'],
            'subject' => ['required', Rule::in(self::SUBJECTS)],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'consent' => ['accepted'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['name' => 'nom et prénom', 'email' => 'e-mail', 'phone' => 'téléphone', 'subject' => 'objet', 'message' => 'message', 'consent' => 'consentement'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'consent.accepted' => 'Merci d’accepter l’utilisation de vos données pour traiter votre demande.',
            'phone.regex' => 'Le numéro de téléphone n’est pas valide.',
        ];
    }
}
