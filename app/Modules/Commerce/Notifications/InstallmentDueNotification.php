<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Notifications;

use App\Modules\Commerce\Models\Installment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** installment_due (CDC §12.2, PAY-04 : rappels automatiques). */
class InstallmentDueNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Installment $installment) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->installment->loadMissing('order');
        $due = $this->installment->due_date->locale('fr')->translatedFormat('j F Y');

        return CommerceMail::make('Échéance à venir · commande '.$this->installment->order->reference, [
            'title' => 'Rappel d’échéance',
            'paragraphs' => ['Bonjour '.($notifiable->first_name ?: $notifiable->name).', une échéance de votre commande '.$this->installment->order->reference.' arrive à terme.'],
            'highlight' => ['label' => $this->installment->label, 'sub' => 'À régler avant le '.$due, 'value' => CommerceMail::fcfa($this->installment->amount)],
            'button' => ['label' => 'Payer l’échéance', 'url' => route('apprenant.orders'), 'tone' => 'navy'],
            'note' => 'Vous préférez un virement ? Choisissez « Virement bancaire » au moment du paiement pour obtenir nos coordonnées.',
        ]);
    }
}
