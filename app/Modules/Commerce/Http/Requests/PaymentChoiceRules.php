<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Http\Requests;

use App\Modules\Commerce\Gateways\GatewayRegistry;
use Illuminate\Validation\Rule;

/** Règles communes au choix du moyen de paiement (caisse et paiement d'échéance). */
final class PaymentChoiceRules
{
    public static function rules(): array
    {
        $methods = app(GatewayRegistry::class)->checkoutMethods();
        $phoneMethods = array_column(array_filter($methods, fn ($m) => $m['needs_phone']), 'key');

        return [
            'payment_method' => ['required', 'string', Rule::in(array_column($methods, 'key'))],
            // Numéro burkinabè : 8 chiffres, indicatif +226 facultatif.
            'phone' => [Rule::requiredIf(fn () => in_array(request('payment_method'), $phoneMethods, true)), 'nullable', 'string', 'regex:/^(\+?226)?[\s.]?(\d{2}[\s.]?){3}\d{2}$/'],
        ];
    }

    public static function messages(): array
    {
        return [
            'payment_method.in' => 'Ce moyen de paiement n’est pas disponible.',
            'phone.required' => 'Indiquez le numéro de téléphone à débiter.',
            'phone.regex' => 'Numéro invalide : 8 chiffres, avec ou sans +226.',
        ];
    }
}
