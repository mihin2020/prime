<?php

declare(strict_types=1);

namespace App\Modules\Cours\Enums;

/** Langues de cours (référentiel LMS-REF-02) ; le français est la langue par défaut. */
enum CourseLanguage: string
{
    case French = 'fr';
    case English = 'en';

    public function label(): string
    {
        return match ($this) {
            self::French => 'Français',
            self::English => 'Anglais',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
