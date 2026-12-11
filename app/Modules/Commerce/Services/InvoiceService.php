<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Services;

use App\Modules\Commerce\Enums\InvoiceType;
use App\Modules\Commerce\Enums\PaymentPlan;
use App\Modules\Commerce\Models\Invoice;
use App\Modules\Commerce\Models\InvoiceSequence;
use App\Modules\Commerce\Models\Order;
use App\Modules\Commerce\Models\Payment;
use App\Modules\Commerce\Models\Refund;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Factures (INV-01 à 04) : numérotation continue par année et par série sous verrou,
 * montants HT / taxe / TTC figés, PDF aux couleurs de la marque, jamais modifiées.
 */
class InvoiceService
{
    public const DISK = 'local';

    public function __construct(private readonly CommerceSettings $settings) {}

    /**
     * Prochain numéro d'une série pour l'année : la ligne de compteur est verrouillée
     * (SELECT … FOR UPDATE) jusqu'à la fin de la transaction, ce qui interdit les doublons.
     *
     * @return array{number: string, sequence: int}
     */
    public function nextNumber(string $series, int $year): array
    {
        return DB::transaction(function () use ($series, $year): array {
            InvoiceSequence::query()->insertOrIgnore([
                'series' => $series, 'year' => $year, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $counter = InvoiceSequence::query()->where(['series' => $series, 'year' => $year])->lockForUpdate()->firstOrFail();
            $next = $counter->last_number + 1;
            $counter->update(['last_number' => $next]);

            return ['number' => sprintf('%s-%d-%05d', $series, $year, $next), 'sequence' => $next];
        });
    }

    /** Facture (comptant), d'acompte ou de solde (échéancier) pour un paiement confirmé. */
    public function issueForPayment(Payment $payment): Invoice
    {
        $payment->loadMissing('installment');
        $order = $payment->order()->with(['items', 'installments', 'user'])->firstOrFail();
        $isSingle = $order->payment_plan === PaymentPlan::Full && $payment->amount === $order->total_amount;
        $type = match (true) {
            $isSingle => InvoiceType::Invoice,
            $order->paid_amount >= $order->total_amount => InvoiceType::Balance,
            default => InvoiceType::Deposit,
        };

        if ($isSingle) {
            $ht = $order->subtotal_amount - $order->discount_amount;
            $tax = $order->tax_amount;
            $lines = $order->items->map(fn ($i) => [
                'label' => $i->title,
                'quantity' => $i->quantity,
                'unit_price' => $i->unit_price,
                'discount' => $i->discount_amount,
                'total' => $i->total_amount,
            ])->all();
            $notes = $order->coupon_code ? 'Remise appliquée : code '.$order->coupon_code.'.' : null;
        } else {
            [$ht, $tax] = $this->split($payment->amount, $order->tax_rate_bp);
            $label = ($payment->installment?->label ?? 'Paiement').' sur la commande '.$order->reference;
            $lines = [['label' => $label, 'quantity' => 1, 'unit_price' => $ht, 'discount' => 0, 'total' => $ht]];
            $notes = 'Objet de la commande : '.$order->items->map(fn ($i) => $i->title.($i->quantity > 1 ? ' × '.$i->quantity : ''))->implode(' ; ')
                .'. Total de la commande : '.$this->fcfa($order->total_amount)
                .'. Réglé à ce jour : '.$this->fcfa($order->paid_amount)
                .'. Reste à payer : '.$this->fcfa($order->balanceDue()).'.';
        }

        return $this->create($order, $type, $this->settings->invoicePrefix(), $ht, $tax, $lines, $notes, paymentId: $payment->id);
    }

    /** Avoir lié à un remboursement (INV-03). */
    public function issueCreditNote(Refund $refund): Invoice
    {
        $order = $refund->order()->with(['invoices', 'user'])->firstOrFail();
        [$ht, $tax] = $this->split($refund->amount, $order->tax_rate_bp);
        $origin = $order->invoices->where('type', '!=', InvoiceType::CreditNote)->pluck('number')->implode(', ');
        $lines = [['label' => 'Remboursement sur la commande '.$order->reference.' : '.$refund->reason, 'quantity' => 1, 'unit_price' => $ht, 'discount' => 0, 'total' => $ht]];
        $notes = $origin !== '' ? 'Avoir se rapportant à : '.$origin.'.' : null;

        return $this->create($order, InvoiceType::CreditNote, $this->settings->invoicePrefix().'-AV', $ht, $tax, $lines, $notes, refundId: $refund->id);
    }

    public function contents(Invoice $invoice): string
    {
        $disk = Storage::disk(self::DISK);
        if (! $disk->exists($invoice->pdfPath())) {
            $this->store($invoice);
        }

        return (string) $disk->get($invoice->pdfPath());
    }

    public function store(Invoice $invoice): void
    {
        Storage::disk(self::DISK)->put($invoice->pdfPath(), $this->render($invoice));
    }

    public function render(Invoice $invoice): string
    {
        $invoice->loadMissing('order');
        $logo = public_path('images/logo.png');

        return Pdf::loadView('pdf.commerce.invoice', [
            'invoice' => $invoice,
            'order' => $invoice->order,
            'seller' => $invoice->seller,
            'billing' => $invoice->billing,
            'taxNote' => $invoice->tax_rate_bp === 0 ? $this->settings->taxNote() : null,
            'logo' => is_file($logo) ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logo)) : null,
        ])->setPaper('a4')->output();
    }

    /** @return array{0: int, 1: int} [HT, taxe] à partir d'un montant TTC */
    public function split(int $ttc, int $rateBp): array
    {
        if ($rateBp <= 0) {
            return [$ttc, 0];
        }
        $ht = (int) round($ttc * 10000 / (10000 + $rateBp));

        return [$ht, $ttc - $ht];
    }

    private function create(Order $order, InvoiceType $type, string $series, int $ht, int $tax, array $lines, ?string $notes, ?int $paymentId = null, ?int $refundId = null): Invoice
    {
        $year = (int) now()->format('Y');
        $numbering = $this->nextNumber($series, $year);

        return Invoice::query()->create([
            'number' => $numbering['number'],
            'series' => $series,
            'year' => $year,
            'sequence' => $numbering['sequence'],
            'type' => $type,
            'order_id' => $order->id,
            'payment_id' => $paymentId,
            'refund_id' => $refundId,
            'user_id' => $order->user_id,
            'currency' => $order->currency,
            'subtotal_amount' => $ht,
            'tax_rate_bp' => $order->tax_rate_bp,
            'tax_amount' => $tax,
            'total_amount' => $ht + $tax,
            'lines' => $lines,
            'billing' => [...$order->billing, 'email' => $order->user->email],
            'seller' => $this->settings->seller(),
            'notes' => $notes,
            'issued_at' => now(),
        ]);
    }

    private function fcfa(int $amount): string
    {
        return number_format($amount, 0, ',', ' ').' FCFA';
    }
}
