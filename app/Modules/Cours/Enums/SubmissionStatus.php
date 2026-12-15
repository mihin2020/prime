<?php

declare(strict_types=1);

namespace App\Modules\Cours\Enums;

/** Statuts d'une remise de devoir (ASG-03). */
enum SubmissionStatus: string
{
    case Submitted = 'submitted';
    case Graded = 'graded';
    case Resubmit = 'resubmit';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Remis',
            self::Graded => 'Corrigé',
            self::Resubmit => 'À refaire',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Submitted => 'c-info',
            self::Graded => 'c-ok',
            self::Resubmit => 'c-warn',
        };
    }
}
