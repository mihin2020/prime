<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Enums;

/** Validation finale exigée pour le certificat (COH-09). */
enum FinalValidation: string
{
    case None = 'none';
    case Assessment = 'assessment';
    case Project = 'project';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Aucune',
            self::Assessment => 'Évaluation finale avec note minimale',
            self::Project => 'Projet corrigé',
        };
    }
}
