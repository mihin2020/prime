<?php

declare(strict_types=1);

namespace App\Modules\Crm\Enums;

/** Statut d'un devis chiffré. */
enum QuoteStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Accepted = 'accepted';
    case Refused = 'refused';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Sent => 'Envoyé',
            self::Accepted => 'Accepté',
            self::Refused => 'Refusé',
            self::Expired => 'Expiré',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'c-mute',
            self::Sent => 'c-info',
            self::Accepted => 'c-ok',
            self::Refused => 'c-err',
            self::Expired => 'c-warn',
        };
    }
}
