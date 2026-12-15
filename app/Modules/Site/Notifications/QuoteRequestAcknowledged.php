<?php

declare(strict_types=1);

namespace App\Modules\Site\Notifications;

use App\Modules\Site\Models\QuoteRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Accusé de réception envoyé (en file) à la personne qui a demandé un devis. */
class QuoteRequestAcknowledged extends Notification implements ShouldQueue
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
            ->subject('Votre demande de devis '.$q->reference.' est bien reçue')
            ->greeting('Bonjour '.$q->contact_name.',')
            ->line('Nous avons bien reçu la demande de devis de '.$q->organization_name.' (référence '.$q->reference.').')
            ->line($q->meeting_at
                ? 'Créneau souhaité pour l’entretien de cadrage : le '.$q->meeting_at->timezone('Africa/Ouagadougou')->translatedFormat('l j F Y à H \h i').'. Nous vous confirmons ce rendez-vous sous 24 h ouvrées.'
                : 'Nous vous recontactons sous 24 h ouvrées.')
            ->line('Après cet échange, vous recevrez votre devis chiffré par e-mail. Vous pourrez l’accepter ou le refuser en ligne.')
            ->salutation('L’équipe '.config('prime.site_name', 'PRIME RISE ACADEMY'));
    }
}
