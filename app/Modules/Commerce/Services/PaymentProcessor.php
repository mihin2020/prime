<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Services;

use App\Core\Events\OrderPaid;
use App\Models\User;
use App\Modules\Commerce\Enums\InstallmentStatus;
use App\Modules\Commerce\Enums\OrderStatus;
use App\Modules\Commerce\Enums\PaymentStatus;
use App\Modules\Commerce\Models\Installment;
use App\Modules\Commerce\Models\Invoice;
use App\Modules\Commerce\Models\Order;
use App\Modules\Commerce\Models\Payment;
use App\Modules\Commerce\Notifications\PaymentFailedNotification;
use App\Modules\Commerce\Notifications\PaymentSucceededNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Seul point d'entrée qui confirme ou fait échouer un paiement (ECO-05) :
 * appelé par le traitement d'un webhook vérifié, la réconciliation auprès du prestataire
 * ou la validation explicite d'un administrateur. Jamais par un retour de navigateur.
 */
class PaymentProcessor
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly CartService $cart,
    ) {}

    /** @return bool vrai si le paiement vient d'être confirmé (faux s'il l'était déjà) */
    public function succeed(Payment $payment, string $source, ?User $actor = null, ?string $note = null, ?string $providerReference = null): bool
    {
        $result = DB::transaction(function () use ($payment, $actor, $note, $providerReference): ?array {
            $p = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($p->status === PaymentStatus::Succeeded) {
                return null;
            }
            $order = Order::query()->lockForUpdate()->findOrFail($p->order_id);
            $installment = $p->installment_id ? Installment::query()->lockForUpdate()->find($p->installment_id) : null;

            $p->forceFill([
                'status' => PaymentStatus::Succeeded,
                'confirmed_at' => now(),
                'provider_reference' => $providerReference ?? $p->provider_reference,
                'failure_reason' => null,
            ]);
            if ($actor !== null) {
                $p->forceFill(['reviewed_by' => $actor->id, 'reviewed_at' => now(), 'review_note' => $note]);
            }

            if ($installment !== null && $installment->status === InstallmentStatus::Paid) {
                // Échéance déjà réglée par une autre tentative : trop-perçu à rembourser par l'administration.
                $p->meta = [...($p->meta ?? []), 'overpayment' => true];
                $p->save();
                Log::warning('Paiement en double sur une échéance déjà réglée.', ['payment' => $p->reference]);

                return null;
            }
            $p->save();

            $installment?->forceFill(['status' => InstallmentStatus::Paid, 'paid_at' => now()])->save();

            $order->paid_amount += $p->amount;
            $fullyPaid = $order->paid_amount >= $order->total_amount;
            $order->status = $fullyPaid ? OrderStatus::Paid : OrderStatus::PartiallyPaid;
            if ($fullyPaid) {
                $order->paid_at = now();
            }
            $order->save();

            $invoice = $this->invoices->issueForPayment($p);

            return [$p, $order, $invoice, $fullyPaid];
        });

        if ($result === null) {
            return false;
        }

        /** @var array{0: Payment, 1: Order, 2: Invoice, 3: bool} $result */
        [$p, $order, $invoice, $fullyPaid] = $result;
        DB::afterCommit(function () use ($p, $order, $invoice, $fullyPaid, $source, $actor): void {
            $order->load(['items', 'user']);
            try {
                $this->invoices->store($invoice);
            } catch (\Throwable $e) {
                // Le PDF sera régénéré à la demande depuis les données figées de la facture.
                report($e);
            }
            $this->cart->clearFor($order->user, $order->eventItems());

            // Accès accordé par les modules propriétaires (MOD-09). partial = solde restant dû.
            OrderPaid::dispatch($order->id, $order->ulid, $order->user_id, $order->eventItems(), ! $fullyPaid);

            $order->user->notify(new PaymentSucceededNotification($order, $p, $invoice));
            activity('commerce')->performedOn($order)->causedBy($actor)
                ->withProperties(['payment' => $p->reference, 'amount' => $p->amount, 'source' => $source, 'invoice' => $invoice->number])
                ->log('Paiement confirmé');
        });

        return true;
    }

    /** @return bool vrai si le paiement vient d'être marqué échoué */
    public function fail(Payment $payment, string $reason, string $source, ?User $actor = null): bool
    {
        $result = DB::transaction(function () use ($payment, $reason, $actor): ?array {
            $p = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if (! $p->status->isOpen()) {
                return null;
            }
            $order = Order::query()->lockForUpdate()->findOrFail($p->order_id);
            $p->forceFill(['status' => PaymentStatus::Failed, 'failure_reason' => mb_substr($reason, 0, 255)]);
            if ($actor !== null) {
                $p->forceFill(['reviewed_by' => $actor->id, 'reviewed_at' => now(), 'review_note' => mb_substr($reason, 0, 500)]);
            }
            $p->save();

            $otherOpen = Payment::query()->where('order_id', $order->id)->whereKeyNot($p->id)
                ->whereIn('status', [PaymentStatus::Pending, PaymentStatus::AwaitingProof, PaymentStatus::ProofSubmitted])->exists();
            if ($order->paid_amount === 0 && ! $otherOpen && in_array($order->status, [OrderStatus::Pending, OrderStatus::AwaitingProof], true)) {
                $order->status = OrderStatus::Failed;
                $order->save();
            }

            return [$p, $order];
        });

        if ($result === null) {
            return false;
        }
        [$p, $order] = $result;
        DB::afterCommit(function () use ($p, $order, $source, $actor): void {
            $order->load(['items', 'user']);
            $order->user->notify(new PaymentFailedNotification($order, $p));
            activity('commerce')->performedOn($order)->causedBy($actor)
                ->withProperties(['payment' => $p->reference, 'reason' => $p->failure_reason, 'source' => $source])
                ->log('Paiement échoué ou refusé');
        });

        return true;
    }
}
