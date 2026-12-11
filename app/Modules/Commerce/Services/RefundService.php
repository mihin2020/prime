<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Services;

use App\Core\Events\OrderRefunded;
use App\Models\User;
use App\Modules\Commerce\Enums\InstallmentStatus;
use App\Modules\Commerce\Enums\OrderStatus;
use App\Modules\Commerce\Enums\PaymentStatus;
use App\Modules\Commerce\Gateways\GatewayRegistry;
use App\Modules\Commerce\Models\Order;
use App\Modules\Commerce\Models\Payment;
use App\Modules\Commerce\Models\Refund;
use App\Modules\Commerce\Notifications\InvoiceIssuedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Remboursement total ou partiel avec retrait d'accès, avoir et journal (ECO-06). */
class RefundService
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly GatewayRegistry $gateways,
    ) {}

    /** @param  array<int, int>  $itemIds  lignes de commande dont l'accès est retiré */
    public function refund(Order $order, int $amount, string $reason, array $itemIds, User $actor): Refund
    {
        [$refund, $order, $creditNote, $revoked] = DB::transaction(function () use ($order, $amount, $reason, $itemIds, $actor): array {
            $order = Order::query()->lockForUpdate()->with('items')->findOrFail($order->id);
            if ($amount < 1 || $amount > $order->refundable()) {
                throw ValidationException::withMessages(['amount' => 'Le montant doit être compris entre 1 et '.number_format($order->refundable(), 0, ',', ' ').' FCFA.']);
            }
            $isTotal = $order->refunded_amount + $amount >= $order->paid_amount;
            $validIds = $order->items->whereNull('access_revoked_at')->pluck('id')->all();
            $revoked = $isTotal && $itemIds === [] ? $validIds : array_values(array_intersect($validIds, $itemIds));

            $payment = Payment::query()->where('order_id', $order->id)->where('status', PaymentStatus::Succeeded)->latest('id')->first();
            $driverStatus = $payment !== null ? ($this->gateways->find($payment->driver)?->refund($payment, $amount) ?? 'manual') : 'manual';
            if ($driverStatus === 'failed') {
                throw ValidationException::withMessages(['amount' => 'Le prestataire a refusé le remboursement.']);
            }

            $refund = Refund::query()->create([
                'order_id' => $order->id,
                'payment_id' => $payment?->id,
                'amount' => $amount,
                'reason' => $reason,
                'revoked_item_ids' => $revoked,
                'driver_status' => $driverStatus,
                'created_by' => $actor->id,
            ]);

            $order->refunded_amount += $amount;
            $order->status = $isTotal ? OrderStatus::Refunded : OrderStatus::PartiallyRefunded;
            $order->save();
            if ($revoked !== []) {
                $order->items()->whereIn('id', $revoked)->update(['access_revoked_at' => now()]);
            }
            if ($isTotal) {
                $order->installments()->where('status', InstallmentStatus::Pending)->update(['status' => InstallmentStatus::Cancelled]);
            }

            return [$refund, $order, $this->invoices->issueCreditNote($refund), $revoked];
        });

        DB::afterCommit(function () use ($refund, $order, $creditNote, $revoked, $actor): void {
            $order->load(['items', 'user']);
            try {
                $this->invoices->store($creditNote);
            } catch (\Throwable $e) {
                report($e);
            }
            OrderRefunded::dispatch($order->id, $order->user_id, $order->eventItems($revoked));
            $order->user->notify(new InvoiceIssuedNotification($creditNote));
            activity('commerce')->performedOn($order)->causedBy($actor)
                ->withProperties(['amount' => $refund->amount, 'credit_note' => $creditNote->number, 'items' => $revoked, 'driver' => $refund->driver_status])
                ->log('Remboursement');
        });

        return $refund;
    }
}
