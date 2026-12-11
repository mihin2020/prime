<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Requests\Admin;

use App\Modules\Site\Enums\HomeVariant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateHomeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cms.page.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['variant' => ['required', Rule::enum(HomeVariant::class)]];
    }
}
