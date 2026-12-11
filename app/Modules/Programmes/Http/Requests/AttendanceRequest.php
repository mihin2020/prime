<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Feuille de présence saisie manuellement (COH-08). L'autorisation (administration
 * ou formateur du programme) est vérifiée par la route et le contrôleur.
 */
class AttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'rows' => ['present', 'array', 'max:2000'],
            'rows.*.user' => ['required', 'string', 'size:26'],
            'rows.*.present' => ['required', 'boolean'],
            'rows.*.minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
        ];
    }
}
