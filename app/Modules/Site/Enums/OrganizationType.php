<?php

declare(strict_types=1);

namespace App\Modules\Site\Enums;

/** Types de structure du formulaire de devis (CRM-01, étape 1). */
enum OrganizationType: string
{
    case Mutual = 'mutual';
    case SocialProtection = 'social_protection';
    case Health = 'health';
    case Company = 'company';
    case Individual = 'individual';

    public function label(): string
    {
        return match ($this) {
            self::Mutual => 'Mutuelle sociale ou union',
            self::SocialProtection => 'Organisme de protection sociale ou de CSU',
            self::Health => 'Pharmacie ou structure de santé',
            self::Company => 'Entreprise ou ONG',
            self::Individual => 'Particulier',
        };
    }

    /** @return array<int, array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $c) => ['value' => $c->value, 'label' => $c->label()], self::cases());
    }
}
