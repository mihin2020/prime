<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Notifications;

use App\Modules\Commerce\Models\Order;
use App\Modules\Commerce\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** payment_failed (CDC §12.2). */
class PaymentFailedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order, public Payment $payment) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return CommerceMail::make('Votre paiement n’a pas abouti', [
            'chip' => ['label' => 'Paiement échoué', 'tone' => 'err'],
            'title' => 'Le paiement n’a pas pu être finalisé',
            'paragraphs' => [
                'Votre paiement de '.CommerceMail::fcfa($this->payment->amount).' pour la commande '.$this->order->reference
                    .' n’a pas abouti ('.($this->payment->failure_reason ?? 'motif non précisé').'). Aucun montant n’a été débité.',
                'Vous pouvez reprendre le paiement depuis votre espace, avec le même moyen ou un autre.',
            ],
            'button' => ['label' => 'Reprendre le paiement', 'url' => route('apprenant.orders'), 'tone' => 'navy'],
        ]);
    }
}
