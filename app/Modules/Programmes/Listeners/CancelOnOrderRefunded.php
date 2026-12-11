<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Listeners;

use App\Core\Events\OrderRefunded;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Services\EnrollmentService;

/** Commande remboursée : annule l'inscription à la cohorte concernée (ECO-06). */
class CancelOnOrderRefunded
{
    public function __construct(private readonly EnrollmentService $enrollments) {}

    public function handle(OrderRefunded $event): void
    {
        foreach ($event->items as $item) {
            if (($item['type'] ?? null) !== Cohort::PURCHASABLE_TYPE) {
                continue;
            }
            $cohort = Cohort::query()->where('ulid', $item['ulid'])->first();
            if ($cohort !== null) {
                $this->enrollments->cancel($cohort, $event->userId, $item['order_item_id'] ?? null);
            }
        }
    }
}
