<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SupportMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'subject' => ['sometimes', 'required', 'string', 'max:160'],
            'category' => ['sometimes', 'required', 'in:access,payment,course,certificate,other'],
            'body' => ['required', 'string', 'max:5000'],
            'internal' => ['sometimes', 'boolean'],
            'files' => ['nullable', 'array', 'max:3'],
            'files.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'files.*.mimes' => 'Les pièces jointes doivent être au format PDF, JPG ou PNG.',
            'files.*.max' => 'Chaque pièce jointe ne doit pas dépasser 5 Mo.',
        ];
    }
}
