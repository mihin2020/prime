<?php

declare(strict_types=1);

namespace App\Modules\Offres\Enums;

/** Statut de publication d'un secteur, d'un élément ou d'une formule. */
enum PublishStatus: string
{
    case Published = 'published';
    case Draft = 'draft';

    public function label(): string
    {
        return match ($this) {
            self::Published => 'Publié',
            self::Draft => 'Brouillon',
        };
    }
}
