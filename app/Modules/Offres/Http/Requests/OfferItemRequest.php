<?php

declare(strict_types=1);

namespace App\Modules\Offres\Http\Requests;

use App\Modules\Offres\Enums\OfferItemType;
use App\Modules\Offres\Enums\OfferUnit;
use App\Modules\Offres\Enums\PriceDisplay;
use App\Modules\Offres\Enums\PublishStatus;
use App\Modules\Offres\Models\OfferItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Création ou modification d'un élément du catalogue (OFF-02). */
class OfferItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('offers.offer.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $item = $this->route('offerItem');

        return [
            'type' => ['required', Rule::enum(OfferItemType::class)],
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:160', 'alpha_dash:ascii', Rule::unique('offer_items', 'slug')->ignore($item instanceof OfferItem ? $item->id : null)],
            'summary' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:20000'],
            'objective' => ['nullable', 'string', 'max:2000'],
            'contents' => ['nullable', 'array', 'max:30'],
            'contents.*' => ['string', 'max:255'],
            'steps' => ['nullable', 'array', 'max:12'],
            'steps.*.title' => ['required', 'string', 'max:120'],
            'steps.*.text' => ['nullable', 'string', 'max:500'],
            'format' => ['nullable', 'string', 'max:160'],
            'deliverable' => ['nullable', 'string', 'max:160'],
            'audience' => ['nullable', 'string', 'max:160'],
            'unit' => ['required', Rule::enum(OfferUnit::class)],
            'unit_quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'base_price' => ['nullable', 'integer', 'min:0', 'max:10000000000'],
            'price_display' => ['required', Rule::enum(PriceDisplay::class)],
            'faq' => ['nullable', 'array', 'max:20'],
            'faq.*.question' => ['required', 'string', 'max:255'],
            'faq.*.answer' => ['nullable', 'string', 'max:2000'],
            'is_featured' => ['boolean'],
            'status' => ['required', Rule::enum(PublishStatus::class)],
            'sectors' => ['nullable', 'array'],
            'sectors.*' => ['string', Rule::exists('offer_sectors', 'ulid')->whereNull('deleted_at')],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'title' => 'titre', 'summary' => 'résumé', 'objective' => 'objectif', 'deliverable' => 'livrable',
            'audience' => 'public', 'unit' => 'unité', 'unit_quantity' => 'quantité de l’unité',
            'base_price' => 'prix de base', 'price_display' => 'affichage du prix',
            'faq.*.question' => 'question', 'steps.*.title' => 'titre de l’étape',
        ];
    }
}
