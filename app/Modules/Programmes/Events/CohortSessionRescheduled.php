<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Events;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Events\Dispatchable;

/** Émis quand une séance est reportée : point d'accroche des notifications aux inscrits (COH-03, COH-12). */
class CohortSessionRescheduled
{
    use Dispatchable;

    public function __construct(
        public readonly int $sessionId,
        public readonly CarbonImmutable $previousStartsAt,
    ) {}
}
