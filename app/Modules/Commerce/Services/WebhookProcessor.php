<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Services;

use App\Modules\Commerce\Gateways\GatewayRegistry;
use App\Modules\Commerce\Models\Payment;
use App\Modules\Commerce\Models\PaymentEvent;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Traitement des notifications de prestataire (PAY-02, SEC-PAY-02) : signature,
 * référence, montant et devise contrôlés, idempotence par identifiant d'événement,
 * journal immuable (table payment_events).
 */
class WebhookProcessor
{
    public function __construct(
        private readonly GatewayRegistry $gateways,
        private readonly PaymentProcessor $processor,
    ) {}

    /** @return array{status: int, message: string} */
    public function handle(string $driver, string $rawBody, array $headers, ?string $ip = null): array
    {
        $gateway = $this->gateways->find($driver);
        if ($gateway === null || ! $gateway->supportsWebhooks()) {
            return ['status' => 404, 'message' => 'Pilote inconnu.'];
        }

        $n = $gateway->parseWebhook($rawBody, $headers);
        $log = fn (string $outcome, string $message, ?string $eventId = null, ?int $paymentId = null) => PaymentEvent::query()->create([
            'driver' => $driver,
            'event_id' => $eventId,
            'payment_id' => $paymentId,
            'reference' => $n->reference !== null ? mb_substr($n->reference, 0, 60) : null,
            'outcome' => $outcome,
            'message' => $message,
            'signature_valid' => $n->signatureValid,
            'payload' => $n->payload,
            'ip' => $ip,
        ]);

        if (! $n->signatureValid) {
            // Identifiant d'événement non fiable : journalisé sans lui pour ne pas bloquer un envoi légitime.
            $log('rejected', 'Signature invalide ou expirée.');

            return ['status' => 401, 'message' => 'Signature invalide.'];
        }
        if ($n->eventId === null || $n->reference === null || $n->status === null || $n->amount === null || $n->currency === null) {
            $log('rejected', 'Notification incomplète.');

            return ['status' => 422, 'message' => 'Notification incomplète.'];
        }
        if (PaymentEvent::query()->where(['driver' => $driver, 'event_id' => $n->eventId])->exists()) {
            return ['status' => 200, 'message' => 'Événement déjà traité.'];
        }

        $payment = Payment::query()->where(['reference' => $n->reference, 'driver' => $driver])->first();
        if ($payment === null) {
            $log('rejected', 'Référence de paiement inconnue.', $n->eventId);

            return ['status' => 422, 'message' => 'Référence inconnue.'];
        }
        if ($n->amount !== $payment->amount || strtoupper($n->currency) !== $payment->currency) {
            $log('rejected', "Montant ou devise incohérents ({$n->amount} {$n->currency} reçus, {$payment->amount} {$payment->currency} attendus).", $n->eventId, $payment->id);

            return ['status' => 422, 'message' => 'Montant ou devise incohérents.'];
        }

        try {
            DB::transaction(function () use ($payment, $n, $log): void {
                Payment::query()->lockForUpdate()->findOrFail($payment->id);
                // L'index unique (driver, event_id) garantit qu'un même événement ne crédite qu'une fois.
                $log('processed', $n->status === 'succeeded' ? 'Paiement confirmé.' : 'Paiement refusé : '.($n->reason ?? 'motif non précisé'), $n->eventId, $payment->id);
                if ($n->status === 'succeeded') {
                    $this->processor->succeed($payment, 'webhook', providerReference: $n->providerReference);
                } else {
                    $this->processor->fail($payment, $n->reason ?? 'Paiement refusé par l’opérateur.', 'webhook');
                }
            });
        } catch (UniqueConstraintViolationException) {
            return ['status' => 200, 'message' => 'Événement déjà traité.'];
        }

        return ['status' => 200, 'message' => 'OK'];
    }
}
