<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class TestimonialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cms.page.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_published' => $this->boolean('is_published'), 'is_example' => $this->boolean('is_example')]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'author_name' => ['required', 'string', 'max:120'],
            'author_role' => ['nullable', 'string', 'max:160'],
            'organization' => ['nullable', 'string', 'max:160'],
            'location' => ['nullable', 'string', 'max:120'],
            'quote' => ['required', 'string', 'max:1500'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_published' => ['boolean'],
            'is_example' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['author_name' => 'nom', 'author_role' => 'fonction', 'organization' => 'organisation', 'location' => 'ville ou pays', 'quote' => 'témoignage', 'rating' => 'note'];
    }
}
