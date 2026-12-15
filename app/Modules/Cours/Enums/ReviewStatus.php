<?php

declare(strict_types=1);

namespace App\Modules\Cours\Enums;

/** Modération des avis (LMS-REV-02). */
enum ReviewStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::Approved => 'Publié',
            self::Rejected => 'Refusé',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'c-warn',
            self::Approved => 'c-ok',
            self::Rejected => 'c-mute',
        };
    }
}
