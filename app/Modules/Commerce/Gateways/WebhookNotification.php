<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Gateways;

/** Notification de prestataire, normalisée par le pilote après vérification de signature. */
final class WebhookNotification
{
    public function __construct(
        public readonly bool $signatureValid,
        public readonly ?string $eventId = null,
        public readonly ?string $reference = null,
        public readonly ?int $amount = null,
        public readonly ?string $currency = null,
        public readonly ?string $status = null,
        public readonly ?string $reason = null,
        public readonly ?string $providerReference = null,
        public readonly array $payload = [],
    ) {}
}
