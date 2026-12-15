<?php

declare(strict_types=1);

namespace App\Modules\Cours\Enums;

/** Reconnaissance délivrée à l'achèvement (transmise au module Certificats via LearningCompleted). */
enum Recognition: string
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
}
