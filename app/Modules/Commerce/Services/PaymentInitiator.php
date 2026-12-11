<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Services;

use App\Modules\Commerce\Enums\InstallmentStatus;
use App\Modules\Commerce\Enums\OrderStatus;
use App\Modules\Commerce\Enums\PaymentStatus;
use App\Modules\Commerce\Gateways\BankTransferGateway;
use App\Modules\Commerce\Gateways\GatewayRegistry;
use App\Modules\Commerce\Models\Installment;
use App\Modules\Commerce\Models\Payment;
use Illuminate\Validation\ValidationException;

/** Crée une tentative de paiement pour une échéance et la confie au pilote choisi. */
class PaymentInitiator
{
    public function __construct(private readonly GatewayRegistry $gateways) {}

    /** @return string URL de redirection (page hébergée ou page d'instructions) */
    public function start(Installment $installment, string $method, ?string $phone): string
    {
        $installment->loadMissing('order');
        $order = $installment->order;
        if ($installment->status !== InstallmentStatus::Pending || ! $order->status->acceptsPayment()) {
            throw ValidationException::withMessages(['installment' => 'Cette échéance ne peut plus être réglée.']);
        }
        $gateway = $this->gateways->gatewayForMethod($method)
            ?? throw ValidationException::withMessages(['payment_method' => 'Ce moyen de paiement n’est pas disponible.']);

        // Une preuve de virement déjà déposée est en cours d'examen : pas de nouvelle tentative.
        if ($installment->payments()->where('status', PaymentStatus::ProofSubmitted)->exists()) {
            throw ValidationException::withMessages(['installment' => 'Une preuve de virement est en cours de vérification pour cette échéance.']);
        }
        // Les tentatives encore ouvertes sont remplacées par la nouvelle.
        $installment->payments()->whereIn('status', [PaymentStatus::Pending, PaymentStatus::AwaitingProof])
            ->update(['status' => PaymentStatus::Cancelled, 'updated_at' => now()]);

        $payment = Payment::query()->create([
            'order_id' => $order->id,
            'installment_id' => $installment->id,
            'user_id' => $order->user_id,
            'driver' => $gateway->key(),
            'method' => $method,
            'amount' => $installment->amount,
            'currency' => $order->currency,
            'status' => PaymentStatus::Pending,
            'phone' => $phone,
        ]);

        if ($order->paid_amount === 0) {
            $order->status = $gateway instanceof BankTransferGateway ? OrderStatus::AwaitingProof : OrderStatus::Pending;
        }
        $order->payment_method = $method;
        $order->save();

        return $gateway->initiate($payment);
    }
}
