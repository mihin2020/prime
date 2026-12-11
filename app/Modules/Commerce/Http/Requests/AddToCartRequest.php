<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Http\Requests;

use App\Core\Contracts\PurchasableResolver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Ajout au panier : seuls (type, ulid, quantité, source) sont acceptés ; aucun prix (ECO-03). */
class AddToCartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(array_keys(app(PurchasableResolver::class)->types()))],
            'ulid' => ['required', 'string', 'size:26', 'alpha_num'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:100'],
            'source' => ['nullable', 'string', 'max:60'],
            'stay' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['type.in' => 'Ce type d’élément ne peut pas être ajouté au panier.'];
    }
}
