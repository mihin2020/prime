<?php

declare(strict_types=1);

namespace App\Modules\Abonnements\Http\Requests;

use App\Modules\Abonnements\Enums\PlanPeriod;
use App\Modules\Abonnements\Enums\PlanStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('subscriptions.plan.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('slug') && $this->filled('name')) {
            $this->merge(['slug' => Str::slug((string) $this->input('name').' '.(string) $this->input('period'))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $plan = $this->route('plan');

        return [
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:170', 'alpha_dash', Rule::unique('subscription_plans', 'slug')->ignore($plan?->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'period' => ['required', Rule::enum(PlanPeriod::class)],
            'trial_days' => ['required', 'integer', 'min:0', 'max:90'],
            'status' => ['required', Rule::enum(PlanStatus::class)],
            'course_ulids' => ['nullable', 'array'],
            'course_ulids.*' => ['string', 'size:26'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nom', 'price' => 'prix', 'period' => 'périodicité', 'trial_days' => 'durée d’essai', 'status' => 'statut'];
    }
}
