<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use Illuminate\Validation\Rules\Password;

trait PasswordValidationRules
{
    /**
     * Mots de passe de 12 à 128 caractères, refus des mots de passe compromis connus en production (SEC-AUTH-01).
     *
     * @return array<int, mixed>
     */
    protected function passwordRules(): array
    {
        $rule = Password::min(12)->max(128)->letters()->numbers();
        if (app()->isProduction()) {
            $rule = $rule->uncompromised();
        }

        return ['required', 'string', $rule, 'confirmed'];
    }
}
