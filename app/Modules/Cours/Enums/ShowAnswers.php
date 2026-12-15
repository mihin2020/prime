<?php

declare(strict_types=1);

namespace App\Modules\Cours\Enums;

/** Affichage de la correction d'un quiz après soumission (CDC §9.1, réglage « Correction »). */
enum ShowAnswers: string
{
    case Never = 'never';
    case AfterSubmit = 'after_submit';
    case AfterPass = 'after_pass';

    public function label(): string
    {
        return match ($this) {
            self::Never => 'Jamais',
            self::AfterSubmit => 'Après chaque tentative',
            self::AfterPass => 'Après réussite',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
