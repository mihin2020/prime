<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Gateways;

use App\Modules\Commerce\Enums\PaymentStatus;
use App\Modules\Commerce\Models\Payment;
use App\Modules\Commerce\Services\CommerceSettings;

/**
 * Virement bancaire : coordonnées affichées, dépôt de la preuve, validation ou refus
 * par l'administrateur (« Valider le paiement » / « Refuser »).
 */
class BankTransferGateway extends AbstractGateway
{
    public const KEY = 'bank_transfer';

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Virement bancaire';
    }

    public function methods(): array
    {
        return [
            ['key' => 'bank_transfer', 'label' => 'Virement bancaire', 'hint' => 'Accès ouvert après validation de la preuve de paiement', 'badge' => 'VIR', 'needs_phone' => false],
        ];
    }

    public function configFields(): array
    {
        return [
            'beneficiary' => 'Bénéficiaire',
            'bank_name' => 'Banque',
            'iban' => 'IBAN / RIB',
            'bic' => 'BIC / SWIFT',
        ];
    }

    /** @return array<string, string> */
    public function details(): array
    {
        return [
            'beneficiary' => $this->config('beneficiary', 'PRIME RISE ACADEMY'),
            'bank_name' => $this->config('bank_name', CommerceSettings::TO_COMPLETE),
            'iban' => $this->config('iban', CommerceSettings::TO_COMPLETE),
            'bic' => $this->config('bic', CommerceSettings::TO_COMPLETE),
        ];
    }

    public function initiate(Payment $payment): string
    {
        $payment->status = PaymentStatus::AwaitingProof;
        $payment->save();

        return route('payments.return', $payment);
    }

    public function refund(Payment $payment, int $amount): string
    {
        return 'manual';
    }
}
