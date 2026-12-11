<?php

declare(strict_types=1);

namespace App\Modules\Site\Enums;

/** Besoins cochés à l'étape 2 du formulaire de devis (maquette Devis). */
enum QuoteNeed: string
{
    case Certificate = 'certificate';
    case CustomTraining = 'custom_training';
    case Support = 'support';
    case Formula = 'formula';

    public function label(): string
    {
        return match ($this) {
            self::Certificate => 'Inscrire une équipe à un certificat',
            self::CustomTraining => 'Formation sur mesure (intra)',
            self::Support => 'Accompagnement (création, agrément, comptabilité…)',
            self::Formula => 'Une formule de l’offre sectorielle',
        };
    }

    /** @return array<int, array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $c) => ['value' => $c->value, 'label' => $c->label()], self::cases());
    }
}
