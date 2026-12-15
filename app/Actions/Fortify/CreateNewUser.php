<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Inscription publique : le compte créé est toujours un apprenant.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'string', 'email:rfc', 'max:190', Rule::unique(User::class)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[+0-9 .-]{8,24}$/'],
            'country' => ['nullable', 'string', 'size:2', 'alpha:ascii'],
            'password' => $this->passwordRules(),
            'terms' => ['accepted'],
        ], [
            'phone.regex' => 'Numéro de téléphone invalide.',
            'terms.accepted' => 'Vous devez accepter les conditions générales.',
        ])->validate();

        $user = User::create([
            'first_name' => $input['first_name'],
            'last_name' => $input['last_name'],
            'name' => trim($input['first_name'].' '.$input['last_name']),
            'email' => mb_strtolower($input['email']),
            'phone' => $input['phone'] ?? null,
            'country' => mb_strtoupper($input['country'] ?? 'BF'),
            'locale' => app()->getLocale(),
            'password' => $input['password'],
        ]);
        $user->assignRole('student');

        return $user;
    }
}
