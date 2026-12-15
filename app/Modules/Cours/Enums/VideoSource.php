<?php

declare(strict_types=1);

namespace App\Modules\Cours\Enums;

/** Source d'une leçon vidéo : plateforme publique ou fichier MP4 sur disque privé (HLS hors périmètre). */
enum VideoSource: string
{
    case Youtube = 'youtube';
    case Vimeo = 'vimeo';
    case File = 'file';

    public function label(): string
    {
        return match ($this) {
            self::Youtube => 'YouTube',
            self::Vimeo => 'Vimeo',
            self::File => 'Fichier MP4',
        };
    }
}
