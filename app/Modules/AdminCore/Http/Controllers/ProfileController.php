<?php

declare(strict_types=1);

namespace App\Modules\AdminCore\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Profil de l'utilisateur connecté (tous rôles) : identité, mot de passe, double authentification. */
class ProfileController
{
    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Profile/Edit', [
            'profile' => $user->only(['name', 'first_name', 'last_name', 'email', 'phone', 'job_title', 'city', 'country', 'locale']),
            'two_factor' => ['enabled' => $user->two_factor_secret !== null, 'confirmed' => $user->two_factor_confirmed_at !== null],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->user()->update($request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:30'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:80'],
            'country' => ['nullable', 'string', 'size:2', 'alpha:ascii'],
            'locale' => ['required', Rule::in(SetLocale::LOCALES)],
        ], [], ['last_name' => 'nom', 'first_name' => 'prénom']));

        return back()->with('success', 'Profil mis à jour.')->withCookie(cookie('locale', $request->user()->locale, 60 * 24 * 365));
    }
}
