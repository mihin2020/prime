<?php

declare(strict_types=1);

namespace App\Modules\Offres\Http\Requests;

use App\Modules\Offres\Enums\InstallmentPlan;
use App\Modules\Offres\Enums\PriceDisplay;
use App\Modules\Offres\Enums\PricingMode;
use App\Modules\Offres\Enums\PublishStatus;
use App\Modules\Offres\Models\Formula;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Création ou modification d'une formule (OFF-03 à OFF-06). */
class FormulaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('offers.offer.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $formula = $this->route('formula');
        $priced = [PricingMode::Flat->value, PricingMode::FlatWithOptions->value, PricingMode::PerParticipant->value, PricingMode::PerDay->value];

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', 'alpha_dash:ascii', Rule::unique('offer_formulas', 'slug')->ignore($formula instanceof Formula ? $formula->id : null)],
            'audience' => ['nullable', 'string', 'max:160'],
            'duration' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:2000'],
            'badge' => ['nullable', 'string', 'max:60'],
            'pricing_mode' => ['required', Rule::enum(PricingMode::class)],
            'price' => ['nullable', 'integer', 'min:0', 'max:10000000000', Rule::requiredIf(fn () => in_array($this->input('pricing_mode'), $priced, true) && $this->input('price_display') !== PriceDisplay::Quote->value)],
            'billable_days' => ['nullable', 'integer', 'min:1', 'max:365', Rule::requiredIf(fn () => $this->input('pricing_mode') === PricingMode::PerDay->value)],
            'price_display' => ['required', Rule::enum(PriceDisplay::class)],
            'show_details' => ['boolean'],
            'installments' => ['nullable', 'array'],
            'installments.*' => [Rule::enum(InstallmentPlan::class)],
            'installments_note' => ['nullable', 'string', 'max:191', Rule::requiredIf(fn () => in_array(InstallmentPlan::Custom->value, (array) $this->input('installments', []), true))],
            'conditions' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::enum(PublishStatus::class)],
            'is_featured' => ['boolean'],
            'sectors' => ['required', 'array', 'min:1'],
            'sectors.*' => ['string', Rule::exists('offer_sectors', 'ulid')->whereNull('deleted_at')],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nom', 'audience' => 'public visé', 'duration' => 'durée', 'pricing_mode' => 'mode de prix',
            'price' => 'prix', 'billable_days' => 'jours facturés', 'price_display' => 'affichage public',
            'installments' => 'échéanciers', 'installments_note' => 'échéancier personnalisé',
            'conditions' => 'conditions particulières', 'sectors' => 'secteurs',
        ];
    }
}
