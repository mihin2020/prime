<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaymentMethodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'enabled' => ['required', 'boolean'],
            'mode' => ['required', 'in:test,live'],
            'api_key' => ['nullable', 'string', 'max:500'],
            'fields' => ['nullable', 'array'],
            'fields.*' => ['nullable', 'string', 'max:190'],
        ];
    }
}
