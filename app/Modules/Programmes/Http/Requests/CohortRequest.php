<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Http\Requests;

use App\Modules\Programmes\Enums\CohortStatus;
use App\Modules\Programmes\Enums\FinalValidation;
use App\Modules\Programmes\Enums\InstallmentPlan;
use App\Modules\Programmes\Models\Cohort;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Création et modification d'une cohorte, de ses créneaux et dates exclues (COH-02, COH-03, COH-09). */
class CohortRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('programmes.programme.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'short_code' => $this->filled('short_code') ? Str::slug((string) $this->input('short_code')) : null,
            'allow_late_enrollment' => $this->boolean('allow_late_enrollment'),
            'slots' => array_values(array_filter((array) $this->input('slots', []), 'is_array')),
            'excluded_dates' => array_values(array_filter((array) $this->input('excluded_dates', []), fn ($d) => is_array($d) && ! empty($d['date']))),
        ]);
    }

    public function rules(): array
    {
        /** @var Cohort|null $cohort */
        $cohort = $this->route('cohort');

        return [
            'name' => ['required', 'string', 'max:255'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'status' => ['required', Rule::enum(CohortStatus::class)],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'price' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'installment_plans' => ['required', 'array', 'min:1'],
            'installment_plans.*' => [Rule::enum(InstallmentPlan::class)],
            'enrollment_deadline' => ['nullable', 'date'],
            'meeting_url' => ['nullable', 'url:https', 'max:500'],
            'allow_late_enrollment' => ['boolean'],
            'recording_access_months' => ['nullable', 'integer', 'min:1', 'max:120'],
            'min_attendance_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'final_validation' => ['required', Rule::enum(FinalValidation::class)],
            'final_min_score' => ['nullable', 'required_if:final_validation,assessment', 'integer', 'min:0', 'max:100'],
            'short_code' => ['nullable', 'string', 'max:40', Rule::unique('cohorts', 'short_code')->ignore($cohort?->id)],
            'slots' => ['array', 'max:14'],
            'slots.*.weekday' => ['required', 'integer', 'between:1,7'],
            'slots.*.starts_at' => ['required', 'date_format:H:i'],
            'slots.*.ends_at' => ['required', 'date_format:H:i'],
            'excluded_dates' => ['array', 'max:200'],
            'excluded_dates.*.date' => ['required', 'date'],
            'excluded_dates.*.reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            foreach ((array) $this->input('slots', []) as $i => $slot) {
                if (($slot['starts_at'] ?? '') !== '' && ($slot['starts_at'] ?? '') === ($slot['ends_at'] ?? '')) {
                    $validator->errors()->add("slots.$i.ends_at", 'L’heure de fin doit différer de l’heure de début.');
                }
            }
        }];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nom de la cohorte', 'starts_on' => 'date de démarrage', 'ends_on' => 'date de fin',
            'capacity' => 'nombre de places', 'price' => 'tarif', 'installment_plans' => 'échéancier',
            'enrollment_deadline' => 'date limite d’inscription', 'meeting_url' => 'lien de visioconférence',
            'min_attendance_percent' => 'présence minimale', 'final_min_score' => 'note minimale',
            'short_code' => 'code court', 'slots.*.starts_at' => 'heure de début', 'slots.*.ends_at' => 'heure de fin',
        ];
    }

    /** @return array<string, mixed> attributs de la cohorte (hors créneaux et dates exclues) */
    public function cohortData(): array
    {
        return collect($this->validated())->except(['slots', 'excluded_dates', 'short_code'])->all();
    }
}
