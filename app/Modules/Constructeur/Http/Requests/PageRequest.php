<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('builder.page.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $page = $this->route('page');

        return [
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('builder_pages', 'slug')->ignore($page?->id)],
            'seo_title' => ['nullable', 'string', 'max:160'],
            'seo_description' => ['nullable', 'string', 'max:300'],
            'seo_image' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['title' => 'titre', 'slug' => 'adresse (slug)', 'seo_title' => 'titre SEO', 'seo_description' => 'description SEO'];
    }

    public function messages(): array
    {
        return ['slug.regex' => 'L’adresse ne peut contenir que des minuscules, des chiffres et des tirets.'];
    }
}
