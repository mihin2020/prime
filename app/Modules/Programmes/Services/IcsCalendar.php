<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Services;

use App\Modules\Programmes\Enums\SessionStatus;
use App\Modules\Programmes\Models\CohortSession;

/**
 * Fichiers iCalendar (RFC 5545) d'une séance ou de toute une cohorte (COH-04).
 * Le lien de réunion n'y figure jamais : il reste réservé aux inscrits dans leur espace.
 */
class IcsCalendar
{
    /** @param iterable<CohortSession> $sessions */
    public function build(string $calendarName, iterable $sessions, string $programmeTitle, ?string $url = null): string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'primeriseacademy.com';
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//PRIME RISE ACADEMY//Programmes certifiants//FR',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:'.$this->escape($calendarName),
        ];

        foreach ($sessions as $session) {
            $summary = $programmeTitle.' · séance '.$session->number.($session->title ? ' : '.$session->title : '');
            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:'.$session->ulid.'@'.$host;
            $lines[] = 'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z');
            $lines[] = 'DTSTART:'.$session->starts_at->copy()->utc()->format('Ymd\THis\Z');
            $lines[] = 'DTEND:'.$session->ends_at->copy()->utc()->format('Ymd\THis\Z');
            $lines[] = 'SUMMARY:'.$this->escape($summary);
            $lines[] = 'DESCRIPTION:'.$this->escape('Séance en direct (heure de référence GMT). Le lien de connexion est disponible dans votre espace apprenant 15 minutes avant le début.');
            if ($url) {
                $lines[] = 'URL:'.$url;
            }
            $lines[] = 'STATUS:'.($session->status === SessionStatus::Cancelled ? 'CANCELLED' : 'CONFIRMED');
            $lines[] = 'END:VEVENT';
        }
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map([$this, 'fold'], $lines))."\r\n";
    }

    private function escape(string $text): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\\,', '\\n', '\\n'], $text);
    }

    /** Plie les lignes à 75 octets (RFC 5545 §3.1). */
    private function fold(string $line): string
    {
        if (strlen($line) <= 75) {
            return $line;
        }
        $out = '';
        $current = '';
        foreach (mb_str_split($line) as $char) {
            if (strlen($current.$char) > ($out === '' ? 75 : 74)) {
                $out .= ($out === '' ? '' : "\r\n ").$current;
                $current = '';
            }
            $current .= $char;
        }

        return $out.($out === '' ? '' : "\r\n ").$current;
    }
}
