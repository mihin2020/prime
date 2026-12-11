<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Enums;

/** Nature d'une pièce comptable (INV-03). */
enum InvoiceType: string
{
    case Invoice = 'invoice';
    case Deposit = 'deposit';
    case Balance = 'balance';
    case CreditNote = 'credit_note';

    public function label(): string
    {
        return match ($this) {
            self::Invoice => 'Facture',
            self::Deposit => 'Facture d’acompte',
            self::Balance => 'Facture de solde',
            self::CreditNote => 'Avoir',
        };
    }
}
