<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Requests\Admin;

use App\Modules\Site\Models\PostCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cms.page.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['slug' => Str::slug((string) ($this->input('slug') ?: $this->input('name')))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var PostCategory|null $category */
        $category = $this->route('category');

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:140', 'alpha_dash', Rule::unique('site_post_categories', 'slug')->ignore($category?->id)],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['name' => 'nom', 'slug' => 'adresse (slug)', 'position' => 'ordre'];
    }
}
