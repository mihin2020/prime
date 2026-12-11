<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Enums;

/** Cycle de vie d'une tentative de paiement. */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case AwaitingProof = 'awaiting_proof';
    case ProofSubmitted = 'proof_submitted';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::AwaitingProof => 'Virement à effectuer',
            self::ProofSubmitted => 'Preuve reçue',
            self::Succeeded => 'Réussi',
            self::Failed => 'Échoué',
            self::Cancelled => 'Annulé',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Succeeded => 'ok',
            self::Failed => 'err',
            self::AwaitingProof, self::ProofSubmitted => 'warn',
            self::Pending => 'info',
            self::Cancelled => 'mute',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Pending, self::AwaitingProof, self::ProofSubmitted], true);
    }
}
