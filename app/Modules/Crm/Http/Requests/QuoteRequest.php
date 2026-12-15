<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class QuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('crm.quote.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:190'],
            'valid_until' => ['required', 'date', 'after_or_equal:today'],
            'tax_rate_bp' => ['required', 'integer', 'min:0', 'max:3000'],
            'terms' => ['nullable', 'string', 'max:5000'],
            'lines' => ['required', 'array', 'min:1', 'max:40'],
            'lines.*.description' => ['required', 'string', 'max:400'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'lines.*.unit_price' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'lines.*.discount_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
        ];
    }
}
