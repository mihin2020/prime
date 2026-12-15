<?php

declare(strict_types=1);

namespace App\Modules\Ia\Http\Requests;

use App\Modules\Ia\Services\Features;
use Illuminate\Foundation\Http\FormRequest;

class GenerateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'feature' => ['required', 'in:'.implode(',', Features::INSTRUCTOR)],
            'subject' => ['nullable', 'string', 'max:200', 'required_if:feature,plan,lesson'],
            'audience' => ['nullable', 'string', 'max:200'],
            'text' => ['nullable', 'string', 'max:60000', 'required_if:feature,quiz,summary,rephrase'],
        ];
    }

    public function messages(): array
    {
        return [
            'subject.required_if' => 'Indiquez le sujet ou le titre.',
            'text.required_if' => 'Collez le texte de la leçon.',
        ];
    }
}
