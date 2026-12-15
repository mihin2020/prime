<?php

declare(strict_types=1);

namespace App\Modules\Cours\Enums;

/** Origine d'une inscription (LMS-ENR-01, LMS-ENR-06). */
enum EnrollmentSource: string
{
    case Purchase = 'purchase';
    case Free = 'free';
    case Manual = 'manual';
    case Bundle = 'bundle';
    case Cohort = 'cohort';
    case Subscription = 'subscription';

    public function label(): string
    {
        return match ($this) {
            self::Purchase => 'Achat',
            self::Free => 'Gratuit',
            self::Manual => 'Inscription manuelle',
            self::Bundle => 'Pack',
            self::Cohort => 'Cohorte',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Purchase => 'c-info',
            self::Free => 'c-mute',
            self::Manual => 'c-gold',
            self::Bundle => 'c-info',
            self::Cohort => 'c-gold',
        };
    }
}
