<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Gateways;

use App\Modules\Commerce\Models\Payment;
use LogicException;

/** Espèces ou chèque : encaissement saisi par un comptable dans l'administration, avec reçu. */
class ManualCashGateway extends AbstractGateway
{
    public const KEY = 'manual_cash';

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Espèces (encaissement manuel)';
    }

    /** Pas proposé à la caisse en ligne : saisi uniquement par l'administration. */
    public function methods(): array
    {
        return [];
    }

    public function isEnabled(): bool
    {
        return (bool) $this->settings->get('gateway.'.self::KEY.'.enabled', true);
    }

    public function initiate(Payment $payment): string
    {
        throw new LogicException('L’encaissement en espèces est saisi par l’administration.');
    }

    public function refund(Payment $payment, int $amount): string
    {
        return 'manual';
    }
}
