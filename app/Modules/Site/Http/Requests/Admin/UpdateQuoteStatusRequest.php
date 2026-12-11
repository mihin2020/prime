<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Requests\Admin;

use App\Modules\Site\Enums\QuoteStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateQuoteStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cms.page.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(QuoteStatus::class)],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
