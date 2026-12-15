<?php

declare(strict_types=1);

namespace App\Modules\Abonnements\Listeners;

use App\Core\Events\OrderRefunded;
use App\Modules\Abonnements\Services\SubscriptionService;

class EndOnOrderRefunded
{
    public function __construct(private readonly SubscriptionService $service) {}

    public function handle(OrderRefunded $event): void
    {
        $this->service->refund($event);
    }
}
