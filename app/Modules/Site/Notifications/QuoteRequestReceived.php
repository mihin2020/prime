<?php

declare(strict_types=1);

namespace App\Modules\Site\Notifications;

use App\Modules\Site\Models\QuoteRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Alerte envoyée (en file) à l'adresse du site à chaque demande de devis. */
class QuoteRequestReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly QuoteRequest $quote) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $q = $this->quote;

        return (new MailMessage)
            ->subject('Nouvelle demande de devis '.$q->reference.' : '.$q->organization_name)
            ->replyTo($q->contact_email, $q->contact_name)
            ->greeting('Nouvelle demande de devis')
            ->line($q->organization_name.' ('.$q->organization_type->label().'), '.$q->location)
            ->line($q->participants.' personne(s) à former, '.$q->sites.' site(s).')
            ->line('Contact : '.$q->contact_name.', '.$q->contact_role.' · '.$q->contact_phone.' · '.$q->contact_email)
            ->line('Entretien de cadrage : '.($q->meeting_mode === 'onsite' ? 'sur place' : 'en ligne')
                .($q->meeting_at ? ', le '.$q->meeting_at->timezone('Africa/Ouagadougou')->translatedFormat('l j F Y à H \h i') : ''))
            ->action('Ouvrir la demande', route('admin.pages.quotes.show', $q));
    }
}
