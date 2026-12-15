<?php

declare(strict_types=1);

namespace App\Modules\Crm\Notifications;

use App\Modules\Crm\Enums\QuoteStatus;
use App\Modules\Crm\Models\Quote;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Prévient l'équipe qu'un client a accepté ou refusé un devis. */
class QuoteDecided extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Quote $quote) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $q = $this->quote->loadMissing('organization');
        $accepted = $q->status === QuoteStatus::Accepted;

        return (new MailMessage)
            ->subject('Devis '.$q->number.($accepted ? ' accepté' : ' refusé').' : '.$q->organization->name)
            ->greeting($accepted ? 'Bonne nouvelle !' : 'Devis refusé')
            ->line($q->organization->name.' a '.($accepted ? 'accepté' : 'refusé').' le devis « '.$q->title.' » ('.number_format($q->total_amount, 0, ',', ' ').' FCFA).')
            ->line($accepted ? 'Accepté par : '.$q->decided_by_name : 'Motif : '.$q->refusal_reason)
            ->action('Ouvrir le devis', route('admin.crm.quotes.show', $q));
    }
}
