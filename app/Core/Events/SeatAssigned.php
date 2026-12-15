<?php

declare(strict_types=1);

namespace App\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Émis quand une place achetée par une organisation (module Organisation) est
 * affectée à un collaborateur. Le module propriétaire de l'élément (Programmes pour
 * `cohort`, Cours pour `course`) l'écoute pour inscrire `userId` sans nouvel achat.
 */
class SeatAssigned
{
    use Dispatchable;

    public function __construct(
        public readonly int $userId,
        public readonly string $type,
        public readonly string $ulid,
        public readonly ?int $orderItemId,
        public readonly string $source = 'organisation',
    ) {}
}
