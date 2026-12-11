<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Services;

use App\Modules\Commerce\Gateways\SimulatedMobileMoneyGateway;
use App\Modules\Commerce\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Page hébergée SIMULÉE d'Orange Money / Moov Money. La décision de l'utilisateur
 * produit une notification signée HMAC-SHA256 envoyée au webhook de la plateforme.
 *
 * Par défaut, la notification est remise directement au traitement du webhook
 * (même code, même vérification de signature) : un appel HTTP vers soi-même
 * bloquerait `php artisan serve`, qui ne traite qu'une requête à la fois.
 * Le paramètre « commerce.simulator.http_delivery » active l'envoi HTTP réel.
 */
class PaymentSimulator
{
    public function __construct(
        private readonly WebhookProcessor $webhooks,
        private readonly CommerceSettings $settings,
    ) {}

    /** @return array{status: int, message: string} */
    public function decide(Payment $payment, bool $approve, ?string $reason = null): array
    {
        $transactionId = 'SIM-'.Str::upper(Str::random(12));
        $reason = $approve ? null : ($reason ?: 'Paiement refusé sur le téléphone (simulation).');
        $payment->meta = [...($payment->meta ?? []), 'simulator' => [
            ...($payment->meta['simulator'] ?? []),
            'decision' => $approve ? 'approved' : 'refused',
            'reason' => $reason,
            'transaction_id' => $transactionId,
            'decided_at' => now()->toIso8601String(),
        ]];
        $payment->save();

        $body = json_encode([
            'event_id' => 'evt_'.Str::ulid(),
            'type' => $approve ? 'payment.succeeded' : 'payment.failed',
            'reference' => $payment->reference,
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'operator' => $payment->method,
            'phone' => $payment->phone,
            'transaction_id' => $transactionId,
            'reason' => $reason,
            'timestamp' => time(),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $headers = [SimulatedMobileMoneyGateway::SIGNATURE_HEADER => SimulatedMobileMoneyGateway::sign($body)];

        if ((bool) $this->settings->get('simulator.http_delivery', false)) {
            $response = Http::timeout(15)->withHeaders($headers)->withBody($body, 'application/json')
                ->post(route('payments.webhook', SimulatedMobileMoneyGateway::KEY));

            return ['status' => $response->status(), 'message' => (string) $response->body()];
        }

        return $this->webhooks->handle(SimulatedMobileMoneyGateway::KEY, $body, $headers, '127.0.0.1');
    }
}
