<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Résultat de la validation finale d'un inscrit (note ou projet validé). */
class EnrollmentResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('programmes.programme.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'final_score' => ['nullable', 'integer', 'min:0', 'max:100'],
            'final_passed' => ['nullable', 'boolean'],
        ];
    }
}
