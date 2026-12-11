<?php

declare(strict_types=1);

namespace App\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Émis par le module Commerce quand une commande est confirmée payée par le
 * prestataire (webhook vérifié, ECO-05) ou validée par l'administrateur (virement).
 * Les modules propriétaires des éléments achetés inscrivent l'acheteur.
 */
class OrderPaid
{
    use Dispatchable;

    /**
     * @param  array<int, array{type: string, ulid: string, quantity: int, order_item_id: int}>  $items
     */
    public function __construct(
        public readonly int $orderId,
        public readonly string $orderUlid,
        public readonly int $userId,
        public readonly array $items,
        public readonly bool $partial = false,
    ) {}
}
