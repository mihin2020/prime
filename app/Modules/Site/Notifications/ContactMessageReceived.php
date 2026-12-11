<?php

declare(strict_types=1);

namespace App\Modules\Site\Notifications;

use App\Modules\Site\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Alerte envoyée (en file) à l'adresse du site à chaque message de contact. */
class ContactMessageReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly ContactMessage $contact) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Nouveau message du site : '.$this->contact->subject)
            ->replyTo($this->contact->email, $this->contact->name)
            ->greeting('Nouveau message de contact')
            ->line('De : '.$this->contact->name.' <'.$this->contact->email.'>'.($this->contact->phone ? ' · '.$this->contact->phone : ''))
            ->line('Objet : '.$this->contact->subject)
            ->line($this->contact->message)
            ->action('Ouvrir dans l’administration', route('admin.pages.messages.show', $this->contact));
    }
}
