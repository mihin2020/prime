<?php

declare(strict_types=1);

namespace App\Modules\Site\Enums;

/**
 * Statut d'une demande de devis reçue par le site. Le pipeline complet des
 * prospects (CRM-03) relève du module CRM ; ces statuts couvrent le traitement initial.
 */
enum QuoteStatus: string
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
            self::MeetingPlanned => 'Cadrage planifié',
            self::QuoteSent => 'Devis envoyé',
            self::Won => 'Gagné',
            self::Lost => 'Perdu',
        };
    }
}
