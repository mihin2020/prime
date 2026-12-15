<?php

declare(strict_types=1);

namespace App\Modules\Cours\Enums;

/** Notation d'un devoir (CDC §9.2) : note sur 20 ou réussite / échec. */
enum GradingMode: string
{
    case Score = 'score';
    case PassFail = 'pass_fail';

    public function label(): string
    {
        return match ($this) {
            self::Score => 'Note sur 20',
            self::PassFail => 'Réussite / échec',
        };
    }
}
