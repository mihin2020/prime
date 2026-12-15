<?php

declare(strict_types=1);

namespace App\Modules\Cours\Http\Requests;

use App\Modules\Cours\Enums\CourseLanguage;
use App\Modules\Cours\Enums\CourseLevel;
use App\Modules\Cours\Enums\Recognition;
use App\Modules\Cours\Models\Course;
use App\Modules\Cours\Services\VideoEmbed;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Fiche d'un cours (assistant §8.2, étapes 1, 3, 4, 5 et 7 regroupées). */
class CourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // L'autorisation fine (formateur du cours ou équipe) est faite par le contrôleur.
    }

    protected function prepareForValidation(): void
    {
        $course = $this->route('course');
        $slug = Str::slug((string) ($this->input('slug') ?: $this->input('title'))) ?: 'cours';
        if (! $course instanceof Course && ! $this->input('slug')) {
            // À la création, l'adresse vient du titre : un titre déjà pris ne doit jamais bloquer.
            $slug = Str::limit($slug, 150, '');
            $base = $slug;
            for ($i = 2; Course::withTrashed()->where('slug', $slug)->exists(); $i++) {
                $slug = $base.'-'.$i;
            }
        }
        $this->merge([
            'slug' => $slug,
            'faq' => array_values(array_filter((array) $this->input('faq', []), fn ($f) => is_array($f) && trim(($f['question'] ?? '').($f['answer'] ?? '')) !== '')),
            'objectives' => array_values(array_filter(array_map('trim', (array) $this->input('objectives', [])), fn ($v) => $v !== '')),
        ]);
        if ($course instanceof Course && $this->input('slug') === null) {
            $this->merge(['slug' => $course->slug]);
        }
    }

    public function rules(): array
    {
        $course = $this->route('course');

        return [
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'slug' => ['required', 'string', 'max:170', Rule::unique('courses', 'slug')->ignore($course instanceof Course ? $course->id : null)],
            'subtitle' => ['nullable', 'string', 'max:250'],
            'description' => ['nullable', 'string', 'max:60000'],
            'objectives' => ['array', 'max:15'],
            'objectives.*' => ['string', 'max:250'],
            'prerequisites' => ['nullable', 'string', 'max:3000'],
            'audience' => ['nullable', 'string', 'max:3000'],
            'category_ulid' => ['nullable', 'string', Rule::exists('course_categories', 'ulid')],
            'level' => ['required', Rule::enum(CourseLevel::class)],
            'language' => ['required', Rule::enum(CourseLanguage::class)],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:20000'],
            'price' => ['required', 'integer', 'min:0', 'max:50000000'],
            'compare_at_price' => ['nullable', 'integer', 'min:0', 'max:50000000'],
            'intro_video_url' => ['nullable', 'url:https', 'max:500'],
            'visual' => ['nullable', 'file', 'max:2048', 'mimes:jpg,jpeg,png,webp'],
            'access_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'cohort_ulid' => ['nullable', 'string', 'size:26', 'alpha_num'],
            'require_all_lessons' => ['boolean'],
            'require_quizzes' => ['boolean'],
            'require_assignments' => ['boolean'],
            'is_sequential' => ['boolean'],
            'faq' => ['array', 'max:20'],
            'faq.*.question' => ['required', 'string', 'max:250'],
            'faq.*.answer' => ['required', 'string', 'max:2000'],
            'recognition' => ['required', Rule::enum(Recognition::class)],
            'is_featured' => ['boolean'],
            'certificate_template_ulid' => ['nullable', 'string', 'size:26', 'alpha_num'],
            'instructors' => ['array'],
            'instructors.*' => ['string', Rule::exists('users', 'ulid')],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v): void {
            $url = $this->input('intro_video_url');
            if ($url && VideoEmbed::provider($url) === null) {
                $v->errors()->add('intro_video_url', 'Indiquez une adresse YouTube ou Vimeo.');
            }
            $old = $this->input('compare_at_price');
            if ($old !== null && $old !== '' && (int) $old <= (int) $this->input('price')) {
                $v->errors()->add('compare_at_price', 'Le prix barré doit être supérieur au prix de vente.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Donnez un titre au cours.',
            'title.min' => 'Le titre doit contenir au moins 3 caractères.',
            'faq.*.question.required' => 'Chaque réponse de la FAQ doit avoir une question.',
            'faq.*.answer.required' => 'Chaque question de la FAQ doit avoir une réponse.',
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'titre', 'price' => 'prix', 'visual' => 'visuel', 'level' => 'niveau'];
    }
}
