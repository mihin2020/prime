<?php

declare(strict_types=1);

namespace App\Modules\Cours\Enums;

/** Cycle de vie d'un cours (CDC §8.2, étape 8 ; LMS-CRS-03). */
enum CourseStatus: string
{
    case Draft = 'draft';
    case Review = 'review';
    case Published = 'published';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Review => 'En validation',
            self::Published => 'Publié',
            self::Archived => 'Archivé',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'c-mute',
            self::Review => 'c-info',
            self::Published => 'c-ok',
            self::Archived => 'c-warn',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
