<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Http\Requests;

use App\Modules\Commerce\Enums\PaymentPlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Caisse (ECO-02). Aucun montant n'est lu depuis le navigateur (ECO-03). */
class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'organization' => ['nullable', 'string', 'max:160'],
            'ifu' => ['nullable', 'string', 'max:30', 'regex:/^[0-9A-Za-z\- ]+$/'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:80'],
            'country' => ['required', 'string', 'size:2', 'alpha'],
            'coupon' => ['nullable', 'string', 'max:40'],
            'payment_plan' => ['required', Rule::enum(PaymentPlan::class)],
            'terms' => ['accepted'],
            ...PaymentChoiceRules::rules(),
        ];
    }

    public function messages(): array
    {
        return [
            'terms.accepted' => 'Vous devez accepter les conditions générales de vente.',
            'ifu.regex' => 'L’IFU ne doit contenir que des chiffres et des lettres.',
            ...PaymentChoiceRules::messages(),
        ];
    }

    /** @return array{name: string, organization: ?string, ifu: ?string, address: string, city: string, country: string} */
    public function billing(): array
    {
        return [
            'name' => $this->string('name')->trim()->toString(),
            'organization' => $this->filled('organization') ? $this->string('organization')->trim()->toString() : null,
            'ifu' => $this->filled('ifu') ? $this->string('ifu')->trim()->toString() : null,
            'address' => $this->string('address')->trim()->toString(),
            'city' => $this->string('city')->trim()->toString(),
            'country' => $this->string('country')->upper()->toString(),
        ];
    }
}
