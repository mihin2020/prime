<?php

declare(strict_types=1);

namespace App\Modules\Certificats\Enums;

/** Nature du document délivré (CRT-01, COH-09). */
enum CertificateKind: string
{
    case Certificate = 'certificate';
    case Attendance = 'attendance';

    public function label(): string
    {
        return match ($this) {
            self::Certificate => 'Certificat',
            self::Attendance => 'Attestation de suivi',
        };
    }

    /** Formule d'attribution imprimée avant le nom du titulaire. */
    public function awardedTo(): string
    {
        return match ($this) {
            self::Certificate => 'est décerné à',
            self::Attendance => 'est délivrée à',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $k) => ['value' => $k->value, 'label' => $k->label()], self::cases());
    }
}
