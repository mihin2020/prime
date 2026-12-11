<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Gateways;

use App\Modules\Commerce\Enums\PaymentStatus;
use App\Modules\Commerce\Models\Payment;

/**
 * Orange Money / Moov Money SIMULÉS, en attendant le choix de l'agrégateur (CDC §24, point 1).
 * Le navigateur est envoyé vers une page hébergée simulée ; la décision y produit une
 * notification signée HMAC-SHA256 (clé config('prime.payment.webhook_secret')) traitée
 * exactement comme un webhook réel. Aucun débit réel.
 */
class SimulatedMobileMoneyGateway extends AbstractGateway
{
    public const KEY = 'simulated_mobile_money';

    public const SIGNATURE_HEADER = 'x-prime-signature';

    /** Tolérance d'horodatage des notifications (anti-rejeu tardif), en secondes. */
    public const TOLERANCE = 900;

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Mobile money (simulation)';
    }

    public function methods(): array
    {
        return [
            ['key' => 'orange_money', 'label' => 'Orange Money', 'hint' => 'Validation sur votre téléphone', 'badge' => 'OM', 'needs_phone' => true],
            ['key' => 'moov_money', 'label' => 'Moov Money', 'hint' => 'Validation sur votre téléphone', 'badge' => 'MOOV', 'needs_phone' => true],
        ];
    }

    public function supportsWebhooks(): bool
    {
        return true;
    }

    public function initiate(Payment $payment): string
    {
        $payment->status = PaymentStatus::Pending;
        $payment->meta = [...($payment->meta ?? []), 'simulator' => [
            'operator' => $payment->method,
            'expires_at' => now()->addMinutes($this->settings->paymentExpiryMinutes())->toIso8601String(),
        ]];
        $payment->save();

        return route('payments.simulator', $payment);
    }

    /** Côté « prestataire simulé » : la décision prise sur la page hébergée fait foi. */
    public function verify(Payment $payment): VerificationResult
    {
        $decision = $payment->meta['simulator']['decision'] ?? null;
        if ($decision === 'approved') {
            return new VerificationResult(VerificationResult::SUCCEEDED, null, $payment->meta['simulator']['transaction_id'] ?? null);
        }
        if ($decision === 'refused') {
            return new VerificationResult(VerificationResult::FAILED, $payment->meta['simulator']['reason'] ?? 'Paiement refusé.');
        }
        if ($payment->created_at->lt(now()->subMinutes($this->settings->paymentExpiryMinutes()))) {
            return new VerificationResult(VerificationResult::FAILED, 'Délai de confirmation dépassé.');
        }

        return new VerificationResult(VerificationResult::PENDING);
    }

    public function refund(Payment $payment, int $amount): string
    {
        return 'succeeded';
    }

    public static function sign(string $rawBody): string
    {
        return 'sha256='.hash_hmac('sha256', $rawBody, (string) config('prime.payment.webhook_secret'));
    }

    public function parseWebhook(string $rawBody, array $headers): WebhookNotification
    {
        $headers = array_change_key_case($headers, CASE_LOWER);
        $given = $headers[self::SIGNATURE_HEADER] ?? null;
        $given = is_array($given) ? ($given[0] ?? null) : $given;
        $secret = (string) config('prime.payment.webhook_secret');
        $payload = json_decode($rawBody, true);
        $payload = is_array($payload) ? $payload : [];

        if ($secret === '' || ! is_string($given) || ! hash_equals(self::sign($rawBody), $given)) {
            return new WebhookNotification(false, payload: $payload);
        }
        $timestamp = (int) ($payload['timestamp'] ?? 0);
        if (abs(time() - $timestamp) > self::TOLERANCE) {
            return new WebhookNotification(false, payload: $payload);
        }

        return new WebhookNotification(
            signatureValid: true,
            eventId: isset($payload['event_id']) ? (string) $payload['event_id'] : null,
            reference: isset($payload['reference']) ? (string) $payload['reference'] : null,
            amount: isset($payload['amount']) && is_numeric($payload['amount']) ? (int) $payload['amount'] : null,
            currency: isset($payload['currency']) ? (string) $payload['currency'] : null,
            status: match ($payload['type'] ?? null) {
                'payment.succeeded' => 'succeeded',
                'payment.failed' => 'failed',
                default => null,
            },
            reason: $payload['reason'] ?? null,
            providerReference: $payload['transaction_id'] ?? null,
            payload: $payload,
        );
    }
}
