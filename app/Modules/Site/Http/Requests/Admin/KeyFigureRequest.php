<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class KeyFigureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cms.page.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_published' => $this->boolean('is_published')]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Un nombre (animé en compteur), éventuellement suivi de « + » ou « % ». Vide = chiffre à compléter, non affiché.
            'value' => ['nullable', 'string', 'max:40', 'regex:/^\d[\d\s]*[+%]?$/u'],
            'suffix' => ['nullable', 'string', 'max:40'],
            'label' => ['required', 'string', 'max:160'],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_published' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['value' => 'valeur', 'suffix' => 'unité', 'label' => 'libellé', 'position' => 'ordre'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['value.regex' => 'La valeur doit être un nombre (ex. 17, 2013, 250+).'];
    }
}
