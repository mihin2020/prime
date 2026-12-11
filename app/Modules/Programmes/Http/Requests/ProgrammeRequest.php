<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Http\Requests;

use App\Modules\Programmes\Enums\ProgrammeStatus;
use App\Modules\Programmes\Models\Programme;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Création et modification d'un programme certifiant (COH-01). */
class ProgrammeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('programmes.programme.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $clean = fn ($v) => collect(is_array($v) ? $v : [])->map(fn ($s) => is_string($s) ? trim($s) : $s)->filter(fn ($s) => is_string($s) && $s !== '')->values()->all();

        $this->merge([
            'slug' => Str::slug((string) ($this->input('slug') ?: $this->input('title'))),
            'sectors' => $clean($this->input('sectors')),
            'outcomes' => $clean($this->input('outcomes')),
            'tools' => $clean($this->input('tools')),
            'weekly_content' => collect($this->input('weekly_content', []))
                ->filter(fn ($row) => is_array($row) && trim((string) ($row['theme'] ?? '')) !== '')
                ->values()->all(),
            'is_featured' => $this->boolean('is_featured'),
        ]);
    }

    public function rules(): array
    {
        /** @var Programme|null $programme */
        $programme = $this->route('programme');

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('programmes', 'slug')->ignore($programme?->id)],
            'badge' => ['nullable', 'string', 'max:40'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'sectors' => ['array', 'max:20'],
            'sectors.*' => ['string', 'max:120'],
            'outcomes' => ['array', 'max:30'],
            'outcomes.*' => ['string', 'max:500'],
            'weekly_content' => ['array', 'max:60'],
            'weekly_content.*.week' => ['nullable', 'string', 'max:40'],
            'weekly_content.*.sessions' => ['nullable', 'string', 'max:120'],
            'weekly_content.*.theme' => ['required', 'string', 'max:500'],
            'compliance' => ['nullable', 'string', 'max:255'],
            'tools' => ['array', 'max:40'],
            'tools.*' => ['string', 'max:255'],
            'prerequisites' => ['nullable', 'string', 'max:5000'],
            'visual' => ['nullable', 'image', 'max:4096'],
            'price' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'status' => ['required', Rule::enum(ProgrammeStatus::class)],
            'is_featured' => ['boolean'],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'instructors' => ['array'],
            'instructors.*' => ['string', Rule::exists('users', 'ulid')],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'titre', 'slug' => 'adresse (slug)', 'subtitle' => 'sous-titre', 'price' => 'prix',
            'weekly_content.*.theme' => 'thème de la semaine', 'visual' => 'visuel', 'color' => 'couleur',
        ];
    }
}
