<?php

declare(strict_types=1);

namespace App\Modules\Offres\Http\Requests;

use App\Modules\Offres\Enums\FormulaItemKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Ajout ou modification d'un élément dans la composition d'une formule (OFF-03). */
class FormulaItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('offers.offer.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $creating = $this->isMethod('post');

        return [
            'item' => [$creating ? 'required' : 'prohibited', 'string', Rule::exists('offer_items', 'ulid')->whereNull('deleted_at')],
            'kind' => ['required', Rule::enum(FormulaItemKind::class)],
            'option_price' => ['nullable', 'integer', 'min:0', 'max:10000000000'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['item' => 'élément', 'kind' => 'inclus ou option', 'option_price' => 'prix de l’option', 'quantity' => 'quantité'];
    }
}
