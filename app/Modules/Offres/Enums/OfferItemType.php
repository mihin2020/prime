<?php

declare(strict_types=1);

namespace App\Modules\Offres\Enums;

/** Nature d'un élément vendable du catalogue (OFF-02). */
enum OfferItemType: string
{
    case Service = 'service';
    case Training = 'training';
    case Programme = 'programme';
    case Workshop = 'workshop';
    case Coaching = 'coaching';
    case Diagnostic = 'diagnostic';
    case MysteryVisit = 'mystery_visit';
    case Support = 'support';
    case TeamBuilding = 'team_building';

    public function label(): string
    {
        return match ($this) {
            self::Service => 'Service',
            self::Training => 'Formation',
            self::Programme => 'Programme',
            self::Workshop => 'Atelier',
            self::Coaching => 'Coaching',
            self::Diagnostic => 'Diagnostic',
            self::MysteryVisit => 'Visite mystère',
            self::Support => 'Accompagnement',
            self::TeamBuilding => 'Team building',
        };
    }

    /** @return array<int, array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $c) => ['value' => $c->value, 'label' => $c->label()], self::cases());
    }
}
