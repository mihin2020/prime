<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubscribeNewsletterRequest extends FormRequest
{
    /** Sac d'erreurs dédié : le formulaire du pied de page ne doit pas afficher celles des autres formulaires. */
    protected $errorBag = 'newsletter';

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['email' => ['required', 'email', 'max:190']];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['email' => 'adresse e-mail'];
    }
}
