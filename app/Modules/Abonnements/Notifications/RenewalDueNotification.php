<?php

declare(strict_types=1);

namespace App\Modules\Abonnements\Notifications;

use App\Modules\Abonnements\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Rappel de renouvellement (aucun lien d'accès aux contenus dans le message). */
class RenewalDueNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Subscription $subscription) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $plan = $this->subscription->plan;
        $link = route()->has('cart.index') ? route('cart.index') : route('abonnements.index');
        $until = $this->subscription->accessUntil()->locale('fr')->isoFormat('D MMMM YYYY');

        return (new MailMessage)
            ->subject('Votre abonnement « '.$plan->name.' » arrive à échéance')
            ->greeting('Bonjour '.$notifiable->name.',')
            ->line('Votre période d’abonnement est terminée. Réglez le renouvellement ('.number_format($plan->price, 0, ',', ' ').' FCFA) avant le '.$until.' pour conserver votre accès.')
            ->action('Renouveler mon abonnement', $link);
    }
}
