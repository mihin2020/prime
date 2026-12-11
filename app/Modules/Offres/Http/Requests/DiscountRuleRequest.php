<?php

declare(strict_types=1);

namespace App\Modules\Offres\Http\Requests;

use App\Modules\Offres\Enums\DiscountScope;
use App\Modules\Offres\Enums\DiscountType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Règle de remise automatique (CPN-05). */
class DiscountRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('offers.offer.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'scope' => ['required', Rule::enum(DiscountScope::class)],
            'sector' => ['nullable', 'string', Rule::requiredIf(fn () => $this->input('scope') === DiscountScope::Sector->value), Rule::exists('offer_sectors', 'ulid')->whereNull('deleted_at')],
            'formula' => ['nullable', 'string', Rule::requiredIf(fn () => $this->input('scope') === DiscountScope::Formula->value), Rule::exists('offer_formulas', 'ulid')->whereNull('deleted_at')],
            'type' => ['required', Rule::enum(DiscountType::class)],
            'threshold' => ['required', 'integer', 'min:2', 'max:1000'],
            'percent' => ['required', 'integer', 'min:1', 'max:90'],
            'is_active' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['name' => 'nom', 'scope' => 'portée', 'sector' => 'secteur', 'formula' => 'formule', 'threshold' => 'seuil', 'percent' => 'pourcentage'];
    }
}
