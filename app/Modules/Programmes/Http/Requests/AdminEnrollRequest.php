<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Ajout manuel d'un inscrit existant, par son adresse e-mail. */
class AdminEnrollRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('programmes.programme.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['email' => 'adresse e-mail'];
    }
}
