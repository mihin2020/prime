<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Core\Auth\GoogleLogin;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Connexion et inscription par Google (apprenants uniquement, SEC-AUTH-09).
 * Les comptes du personnel, des formateurs et des organisations gardent leur mot de passe (et la 2FA obligatoire).
 */
class GoogleController
{
    public function redirect(Request $request, GoogleLogin $google): RedirectResponse
    {
        abort_unless($google->enabled(), 404);
        $from = $request->query('depuis') === 'inscription' ? 'register' : 'login';

        return redirect()->away($google->authorizationUrl($from));
    }

    public function callback(Request $request, GoogleLogin $google): RedirectResponse
    {
        abort_unless($google->enabled(), 404);
        $from = session()->pull('google.from', 'login');
        $state = (string) session()->pull('google.state', '');
        $verifier = (string) session()->pull('google.verifier', '');
        $back = fn (string $message): RedirectResponse => redirect()->route($from === 'register' ? 'register' : 'login')->withErrors(['email' => $message]);

        if ($request->filled('error')) {
            return $back('La connexion avec Google a été annulée.');
        }
        if ($state === '' || $verifier === '' || ! hash_equals($state, (string) $request->query('state')) || ! $request->filled('code')) {
            return $back('La demande de connexion a expiré. Recommencez.');
        }

        try {
            $identity = $google->identity((string) $request->query('code'), $verifier);
        } catch (\Throwable $e) {
            report($e);

            return $back('Google n’a pas pu confirmer votre identité. Réessayez, ou utilisez votre adresse e-mail.');
        }
        if (! $identity['email_verified']) {
            return $back('Votre adresse e-mail Google n’est pas vérifiée.');
        }

        $user = User::withTrashed()->where('google_id', $identity['sub'])->first() ?? User::withTrashed()->where('email', $identity['email'])->first();

        if ($user === null) {
            $user = $this->register($identity);
        } else {
            if ($user->trashed()) {
                return $back('Ce compte est désactivé. Contactez-nous.');
            }
            // Réservé aux apprenants : le personnel, les formateurs et les organisations se connectent par mot de passe.
            if ($user->roles->pluck('name')->diff(['student'])->isNotEmpty()) {
                return $back('Ce compte professionnel se connecte avec son adresse e-mail et son mot de passe.');
            }
            if ($user->google_id !== null && $user->google_id !== $identity['sub']) {
                return $back('Cette adresse e-mail est déjà liée à un autre compte Google.');
            }
            $this->link($user, $identity['sub']);
        }

        activity('auth')->causedBy($user)->log('login.google');

        // Authentification à deux facteurs de l'apprenant, si elle est activée : même étape que la connexion classique.
        if ($user->two_factor_confirmed_at !== null) {
            $request->session()->put(['login.id' => $user->getKey(), 'login.remember' => false]);

            return redirect()->route('two-factor.login');
        }

        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route($user->homeRoute()));
    }

    /** @param  array{sub: string, email: string, given_name: ?string, family_name: ?string, name: ?string}  $identity */
    private function register(array $identity): User
    {
        $name = trim((string) ($identity['name'] ?? ''));
        $first = $identity['given_name'] ?: Str::before($name, ' ') ?: Str::before($identity['email'], '@');
        $last = $identity['family_name'] ?: trim(Str::after($name, ' ')) ?: null;
        if ($last === $first || $last === '') {
            $last = null;
        }

        $user = new User([
            'first_name' => Str::limit($first, 80, ''),
            'last_name' => $last ? Str::limit($last, 80, '') : null,
            'name' => Str::limit($name !== '' ? $name : $first, 190, ''),
            'email' => $identity['email'],
            'country' => 'BF',
            'locale' => app()->getLocale(),
            'password' => Str::random(64), // jamais utilisé : l'apprenant peut en définir un via « Mot de passe oublié »
        ]);
        $user->forceFill(['google_id' => $identity['sub'], 'email_verified_at' => now()])->save();
        $user->assignRole('student');

        return $user;
    }

    /** Lie le compte à Google. Un compte jamais vérifié perd son mot de passe : il pouvait avoir été créé par un tiers avec cette adresse. */
    private function link(User $user, string $sub): void
    {
        $changes = [];
        if ($user->google_id === null) {
            $changes['google_id'] = $sub;
        }
        if ($user->email_verified_at === null) {
            $changes['email_verified_at'] = now();
            $changes['password'] = Str::random(64);
            $changes['remember_token'] = null;
        }
        if ($changes !== []) {
            $user->forceFill($changes)->save();
        }
    }
}
