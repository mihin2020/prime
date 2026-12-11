<?php

declare(strict_types=1);

namespace App\Modules\Site\Enums;

enum ContactStatus: string
{
    case New = 'new';
    case InProgress = 'in_progress';
    case Handled = 'handled';
    case Spam = 'spam';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Nouveau',
            self::InProgress => 'En cours',
            self::Handled => 'Traité',
            self::Spam => 'Indésirable',
        };
    }
}
