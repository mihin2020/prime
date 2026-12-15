<?php

declare(strict_types=1);

namespace App\Modules\Crm\Notifications;

use App\Modules\Crm\Models\Quote;
use App\Modules\Crm\Services\QuotePdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Envoi (en file) du devis au client : PDF joint et lien de consultation sécurisé. */
class QuoteSent extends Notification implements ShouldQueue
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
        $q = $this->quote;

        return (new MailMessage)
            ->subject('Devis '.$q->number.' : '.$q->title)
            ->greeting('Bonjour,')
            ->line('Veuillez trouver votre devis « '.$q->title.' » d’un montant de '.number_format($q->total_amount, 0, ',', ' ').' FCFA, valable jusqu’au '.$q->valid_until->format('d/m/Y').'.')
            ->action('Consulter, accepter ou refuser le devis', $q->publicUrl())
            ->attachData(app(QuotePdf::class)->render($q), $q->number.'.pdf', ['mime' => 'application/pdf']);
    }
}
