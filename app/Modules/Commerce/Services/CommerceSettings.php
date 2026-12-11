<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Services;

use App\Core\Settings\SettingsRepository;

/**
 * Paramètres du module (lus via SettingsRepository, clés « commerce.* »).
 * Les mentions légales valent « à compléter » tant que l'administration ne les a pas saisies.
 */
class CommerceSettings
{
    public const TO_COMPLETE = 'à compléter';

    public function __construct(private readonly SettingsRepository $settings) {}

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->settings->get('commerce.'.$key);

        return $value === null || $value === '' ? $default : $value;
    }

    public function set(string $key, mixed $value, bool $secret = false): void
    {
        $this->settings->set('commerce.'.$key, $value, 'commerce', $secret);
    }

    /** Taux de taxe en points de base (1 800 = 18 %). 0 par défaut (INV-02 : à confirmer par le comptable). */
    public function taxRateBp(): int
    {
        return max(0, (int) round(((float) $this->get('tax_rate', 0)) * 100));
    }

    public function taxNote(): string
    {
        return $this->taxRateBp() === 0
            ? (string) $this->get('tax_exemption_note', 'Exonération de TVA : régime fiscal et mention exacte à confirmer par le comptable.')
            : (string) $this->get('tax_label', 'TVA');
    }

    public function invoicePrefix(): string
    {
        return (string) $this->get('invoice_prefix', 'PRA');
    }

    /** Montant minimal (TTC) pour proposer un échéancier (PAY-04). */
    public function installmentMinAmount(): int
    {
        return (int) $this->get('installment_min_amount', 100000);
    }

    public function balanceDays(): int
    {
        return (int) $this->get('installment_balance_days', 60);
    }

    public function stepDays(): int
    {
        return (int) $this->get('installment_step_days', 30);
    }

    /** Délai au-delà duquel un paiement mobile sans réponse est considéré expiré (minutes). */
    public function paymentExpiryMinutes(): int
    {
        return (int) $this->get('payment_expiry_minutes', 30);
    }

    /**
     * Mentions légales du vendeur figées sur chaque facture (INV-01).
     *
     * @return array<string, string>
     */
    public function seller(): array
    {
        return [
            'legal_name' => (string) $this->get('legal_name', (string) $this->settings->get('site_name', 'PRIME RISE ACADEMY')),
            'address' => (string) $this->get('legal_address', (string) $this->settings->get('address', self::TO_COMPLETE)),
            'ifu' => (string) $this->get('legal_ifu', self::TO_COMPLETE),
            'rccm' => (string) $this->get('legal_rccm', self::TO_COMPLETE),
            'tax_regime' => (string) $this->get('legal_tax_regime', self::TO_COMPLETE),
            'phone' => (string) $this->settings->get('phone', ''),
            'email' => (string) $this->settings->get('email', ''),
        ];
    }
}
