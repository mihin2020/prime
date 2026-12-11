<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Gateways;

use App\Modules\Commerce\Models\Payment;

/**
 * Pilote de paiement (PAY-01) : une interface commune, un pilote par prestataire.
 * Un futur agrégateur (CinetPay, PayDunya, FedaPay, Ligdicash…) implémente ce contrat
 * et s'enregistre dans GatewayRegistry, sans toucher au reste du module.
 */
interface PaymentGateway
{
    /** Clé stable du pilote (utilisée dans l'URL du webhook). */
    public function key(): string;

    public function label(): string;

    /**
     * Moyens proposés à la caisse par ce pilote.
     *
     * @return array<int, array{key: string, label: string, hint: string, badge: string, needs_phone: bool}>
     */
    public function methods(): array;

    public function isEnabled(): bool;

    /** Vrai si le pilote reçoit des notifications serveur à serveur. */
    public function supportsWebhooks(): bool;

    /** Démarre le paiement et renvoie l'URL où envoyer le navigateur (page hébergée ou instructions). */
    public function initiate(Payment $payment): string;

    /** Interroge le prestataire sur l'état réel du paiement (réconciliation). */
    public function verify(Payment $payment): VerificationResult;

    /** Demande un remboursement ; renvoie « succeeded », « manual » (à effectuer hors plateforme) ou « failed ». */
    public function refund(Payment $payment, int $amount): string;

    /** Vérifie la signature et extrait les données d'une notification. */
    public function parseWebhook(string $rawBody, array $headers): WebhookNotification;
}
