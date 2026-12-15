<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Identifiants d'un compte créé par l'équipe. Envoyée tout de suite : le mot de passe ne passe jamais par la file d'attente. */
class AccountCreated extends Notification
{
    public function __construct(public readonly string $password, private readonly string $role) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Votre compte '.config('app.name'))
            ->greeting('Bonjour '.($notifiable->first_name ?: $notifiable->name).',')
            ->line('Un compte « '.$this->role.' » vient d’être créé pour vous sur '.config('app.name').'. Voici vos identifiants :')
            ->line('**Adresse e-mail :** '.$notifiable->email)
            ->line('**Mot de passe provisoire :** `'.$this->password.'`')
            ->action('Me connecter', route('login'))
            ->line('À votre première connexion, vous choisirez votre propre mot de passe.')
            ->line('Si vous n’attendiez pas ce message, ignorez-le.');
    }
}
