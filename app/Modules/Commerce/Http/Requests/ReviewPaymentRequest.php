<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validation ou refus d'un virement : note interne (obligatoire pour un refus). */
class ReviewPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'note' => [$this->routeIs('admin.payments.reject') ? 'required' : 'nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return ['note.required' => 'Indiquez le motif du refus : il sera communiqué au client.'];
    }
}
