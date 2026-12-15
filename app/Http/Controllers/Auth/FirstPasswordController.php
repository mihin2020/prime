<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Fortify\PasswordValidationRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Remplacement du mot de passe provisoire reçu par e-mail, à la première connexion. */
class FirstPasswordController
{
    use PasswordValidationRules;

    public function show(Request $request): Response|RedirectResponse
    {
        return $request->user()->must_change_password ? Inertia::render('Auth/FirstPassword') : to_route('space');
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->must_change_password, 403);
        $data = $request->validate(['password' => $this->passwordRules()]);
        if (Hash::check($data['password'], $request->user()->password)) {
            throw ValidationException::withMessages(['password' => 'Choisissez un mot de passe différent du mot de passe provisoire.']);
        }
        $request->user()->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();

        return to_route($request->user()->homeRoute())->with('success', 'Votre mot de passe est enregistré.');
    }
}
