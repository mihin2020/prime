<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Enums;

/** Statut d'une cohorte (COH-02). */
enum CohortStatus: string
{
    case Draft = 'draft';
    case Open = 'open';
    case Full = 'full';
    case Running = 'running';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Open => 'Inscriptions ouvertes',
            self::Full => 'Complet',
            self::Running => 'En cours',
            self::Completed => 'Terminée',
        };
    }

    /** Classe de pastille (chip) utilisée par le front. */
    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'c-warn',
            self::Open => 'c-ok',
            self::Full => 'c-err',
            self::Running => 'c-info',
            self::Completed => 'c-mute',
        };
    }

    /** Statuts visibles du public. */
    public static function publicValues(): array
    {
        return [self::Open->value, self::Full->value, self::Running->value];
    }
}
