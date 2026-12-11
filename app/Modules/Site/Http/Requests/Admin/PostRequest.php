<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Requests\Admin;

use App\Modules\Site\Enums\PostStatus;
use App\Modules\Site\Models\Post;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cms.page.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $tags = $this->input('tags');
        if (is_string($tags)) {
            $tags = array_values(array_filter(array_map(fn ($t) => trim(ltrim(trim($t), '#')), explode(',', $tags))));
        }

        $this->merge([
            'slug' => Str::slug((string) ($this->input('slug') ?: $this->input('title'))),
            'tags' => $tags ?: [],
            'is_featured' => $this->boolean('is_featured'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Post|null $post */
        $post = $this->route('post');

        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:220', 'alpha_dash', Rule::unique('site_posts', 'slug')->ignore($post?->id)],
            'post_category_id' => ['nullable', 'integer', Rule::exists('site_post_categories', 'id')],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string', 'max:200000'],
            'tags' => ['array', 'max:12'],
            'tags.*' => ['string', 'max:40'],
            'status' => ['required', Rule::enum(PostStatus::class)],
            'published_at' => ['nullable', 'date', Rule::requiredIf($this->input('status') === PostStatus::Published->value)],
            'is_featured' => ['boolean'],
            'seo_title' => ['nullable', 'string', 'max:200'],
            'seo_description' => ['nullable', 'string', 'max:300'],
            'cta_label' => ['nullable', 'string', 'max:160'],
            'cta_url' => ['nullable', 'string', 'max:300', 'regex:/^(https:\/\/|\/)/'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'title' => 'titre', 'slug' => 'adresse (slug)', 'post_category_id' => 'catégorie', 'excerpt' => 'extrait',
            'body' => 'contenu', 'status' => 'statut', 'published_at' => 'date de publication',
            'cta_label' => 'texte de l’appel à l’action', 'cta_url' => 'lien de l’appel à l’action',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['cta_url.regex' => 'Le lien doit commencer par https:// ou /.'];
    }
}
