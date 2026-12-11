<?php

declare(strict_types=1);

namespace App\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** Émis après un remboursement : les modules retirent l'accès correspondant (ECO-06). */
class OrderRefunded
{
    use Dispatchable;

    /**
     * @param  array<int, array{type: string, ulid: string, quantity: int, order_item_id: int}>  $items
     */
    public function __construct(
        public readonly int $orderId,
        public readonly int $userId,
        public readonly array $items,
    ) {}
}
