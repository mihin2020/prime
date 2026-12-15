<?php

declare(strict_types=1);

namespace App\Modules\Crm\Enums;

/** Colonnes du pipeline des prospects (CRM-03, version simplifiée). */
enum OpportunityStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case MeetingPlanned = 'meeting_planned';
    case QuoteSent = 'quote_sent';
    case Won = 'won';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Nouveau',
            self::Contacted => 'Contacté',
            self::MeetingPlanned => 'Entretien planifié',
            self::QuoteSent => 'Devis envoyé',
            self::Won => 'Gagné',
            self::Lost => 'Perdu',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::New => 'c-info',
            self::Contacted, self::MeetingPlanned => 'c-warn',
            self::QuoteSent => 'c-gold',
            self::Won => 'c-ok',
            self::Lost => 'c-err',
        };
    }

    /** @return array<int, array{value: string, label: string, tone: string}> */
    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label(), 'tone' => $s->tone()], self::cases());
    }
}
