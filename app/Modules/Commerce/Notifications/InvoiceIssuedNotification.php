<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Notifications;

use App\Modules\Commerce\Models\Invoice;
use App\Modules\Commerce\Services\InvoiceService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** invoice_issued (CDC §12.2) : envoyé pour les pièces émises hors confirmation de paiement (avoirs). */
class InvoiceIssuedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Invoice $invoice) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return CommerceMail::make($this->invoice->type->label().' '.$this->invoice->number, [
            'chip' => ['label' => $this->invoice->type->label().' émise', 'tone' => 'ok'],
            'title' => $this->invoice->type->label().' '.$this->invoice->number,
            'paragraphs' => ['Un document comptable a été émis à votre nom. Il est joint à cet e-mail et disponible dans votre espace.'],
            'rows' => [['label' => 'Montant TTC', 'value' => CommerceMail::fcfa($this->invoice->total_amount), 'strong' => true]],
            'button' => ['label' => 'Voir mes achats et factures', 'url' => route('apprenant.orders'), 'tone' => 'navy'],
        ])->attachData(app(InvoiceService::class)->contents($this->invoice), $this->invoice->fileName(), ['mime' => 'application/pdf']);
    }
}
