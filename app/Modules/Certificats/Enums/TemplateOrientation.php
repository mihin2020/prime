<?php

declare(strict_types=1);

namespace App\Modules\Certificats\Enums;

/** Orientation de la page A4 du modèle (CRT-02). */
enum TemplateOrientation: string
{
    case Landscape = 'landscape';
    case Portrait = 'portrait';

    public function label(): string
    {
        return match ($this) {
            self::Landscape => 'A4 paysage',
            self::Portrait => 'A4 portrait',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $o) => ['value' => $o->value, 'label' => $o->label()], self::cases());
    }
}
