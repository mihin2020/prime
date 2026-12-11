<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Notifications;

use App\Modules\Commerce\Models\Invoice;
use App\Modules\Commerce\Models\Order;
use App\Modules\Commerce\Models\Payment;
use App\Modules\Commerce\Services\InvoiceService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** payment_success (CDC §12.2) : récapitulatif et facture PDF jointe. */
class PaymentSucceededNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order, public Payment $payment, public Invoice $invoice) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->order->loadMissing('items');
        $rows = $this->order->items->map(fn ($i) => ['label' => $i->title.($i->quantity > 1 ? ' × '.$i->quantity : ''), 'value' => number_format($i->subtotal_amount, 0, ',', ' ')])->all();
        if ($this->order->discount_amount > 0) {
            $rows[] = ['label' => 'Remise '.$this->order->coupon_code, 'value' => '−'.number_format($this->order->discount_amount, 0, ',', ' '), 'green' => true];
        }
        if ($this->order->tax_amount > 0) {
            $rows[] = ['label' => 'Taxe', 'value' => number_format($this->order->tax_amount, 0, ',', ' ')];
        }
        $rows[] = ['label' => 'Montant payé', 'value' => CommerceMail::fcfa($this->payment->amount), 'strong' => true];

        $mail = CommerceMail::make('Paiement reçu · commande '.$this->order->reference, [
            'chip' => ['label' => 'Paiement confirmé', 'tone' => 'ok'],
            'title' => 'Merci pour votre achat, '.($notifiable->first_name ?: $notifiable->name),
            'paragraphs' => $this->order->balanceDue() > 0
                ? ['Votre paiement a bien été reçu. Reste à régler sur cette commande : '.CommerceMail::fcfa($this->order->balanceDue()).'.']
                : [],
            'rows' => $rows,
            'button' => ['label' => 'Voir mes achats et factures', 'url' => route('apprenant.orders')],
            'note' => 'Votre facture '.$this->invoice->number.' est jointe et disponible dans « Achats et factures ».',
        ]);

        return $mail->attachData(app(InvoiceService::class)->contents($this->invoice), $this->invoice->fileName(), ['mime' => 'application/pdf']);
    }
}
