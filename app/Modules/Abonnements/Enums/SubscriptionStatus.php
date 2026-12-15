<?php

declare(strict_types=1);

namespace App\Modules\Abonnements\Enums;

enum SubscriptionStatus: string
{
    case Trialing = 'trialing';
    case Active = 'active';
    case PastDue = 'past_due';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Trialing => 'Essai',
            self::Active => 'Actif',
            self::PastDue => 'En retard',
            self::Cancelled => 'Annulé',
            self::Expired => 'Expiré',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Trialing => 'c-info',
            self::Active => 'c-ok',
            self::PastDue => 'c-warn',
            self::Cancelled => 'c-mute',
            self::Expired => 'c-err',
        };
    }
}
