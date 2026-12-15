<?php

declare(strict_types=1);

namespace App\Modules\Certificats\Enums;

/** Les cinq mises en page fournies ; chacune a son gabarit pdf/certificats/designs/{valeur}. */
enum TemplateDesign: string
{
    case Classique = 'classique';
    case Prestige = 'prestige';
    case Institutionnel = 'institutionnel';
    case Moderne = 'moderne';
    case Epure = 'epure';

    public function label(): string
    {
        return match ($this) {
            self::Classique => 'Classique',
            self::Prestige => 'Prestige',
            self::Institutionnel => 'Institutionnel',
            self::Moderne => 'Moderne',
            self::Epure => 'Épuré',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $d) => ['value' => $d->value, 'label' => $d->label()], self::cases());
    }
}
