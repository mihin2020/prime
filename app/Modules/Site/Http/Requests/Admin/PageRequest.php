<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Requests\Admin;

use App\Modules\Site\Models\Page;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cms.page.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        /** @var Page|null $page */
        $page = $this->route('page');
        $this->merge([
            // Le slug d'une page existante est figé : les routes publiques en dépendent.
            'slug' => $page ? $page->slug : Str::slug((string) ($this->input('slug') ?: $this->input('title'))),
            'needs_legal_review' => $this->boolean('needs_legal_review'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Page|null $page */
        $page = $this->route('page');

        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:140', 'alpha_dash', Rule::unique('site_pages', 'slug')->ignore($page?->id)],
            'summary' => ['nullable', 'string', 'max:300'],
            'body' => ['required', 'string', 'max:200000'],
            'needs_legal_review' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['title' => 'titre', 'slug' => 'adresse (slug)', 'summary' => 'résumé', 'body' => 'contenu'];
    }
}
