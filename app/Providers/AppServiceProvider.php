<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Le super-administrateur dispose de tous les droits (CDC §4.1).
        Gate::before(fn ($user) => $user->hasRole('super-admin') ? true : null);

        Date::setLocale('fr');

        ResetPassword::toMailUsing(fn (object $user, string $token) => (new MailMessage)
            ->subject('Réinitialisation de votre mot de passe')
            ->greeting('Bonjour '.($user->first_name ?: $user->name).',')
            ->line('Vous avez demandé un nouveau mot de passe pour votre compte '.config('app.name').'.')
            ->action('Choisir un nouveau mot de passe', route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()]))
            ->line('Ce lien est valable '.config('auth.passwords.users.expire').' minutes.')
            ->line('Si vous n’êtes pas à l’origine de cette demande, ignorez ce message : votre mot de passe reste inchangé.'));

        VerifyEmail::toMailUsing(fn (object $user, string $url) => (new MailMessage)
            ->subject('Confirmez votre adresse e-mail')
            ->greeting('Bienvenue '.($user->first_name ?: $user->name).',')
            ->line('Votre compte '.config('app.name').' est créé. Confirmez votre adresse e-mail pour accéder à votre espace.')
            ->action('Confirmer mon adresse', $url)
            ->line('Si vous n’avez pas créé de compte, ignorez ce message.'));
    }
}
