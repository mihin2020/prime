<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Gateways;

use App\Modules\Commerce\Models\Payment;
use App\Modules\Commerce\Services\CommerceSettings;
use LogicException;

/** Paramètres communs : activation, mode test/production, clé API chiffrée (SEC-PAY-03). */
abstract class AbstractGateway implements PaymentGateway
{
    public function __construct(protected readonly CommerceSettings $settings) {}

    public function isEnabled(): bool
    {
        return (bool) $this->settings->get('gateway.'.$this->key().'.enabled', false);
    }

    public function mode(): string
    {
        return (string) $this->settings->get('gateway.'.$this->key().'.mode', 'test');
    }

    public function hasApiKey(): bool
    {
        return $this->settings->get('gateway.'.$this->key().'.api_key') !== null;
    }

    /** Champs de configuration propres au pilote (hors secrets), éditables dans l'administration. */
    public function configFields(): array
    {
        return [];
    }

    public function config(string $field, ?string $default = null): ?string
    {
        $value = $this->settings->get('gateway.'.$this->key().'.'.$field);

        return $value === null ? $default : (string) $value;
    }

    public function supportsWebhooks(): bool
    {
        return false;
    }

    public function verify(Payment $payment): VerificationResult
    {
        return new VerificationResult(VerificationResult::PENDING);
    }

    public function parseWebhook(string $rawBody, array $headers): WebhookNotification
    {
        throw new LogicException('Ce pilote ne reçoit pas de webhook.');
    }
}
