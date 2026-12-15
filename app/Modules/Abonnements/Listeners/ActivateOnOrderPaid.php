<?php

declare(strict_types=1);

namespace App\Modules\Abonnements\Listeners;

use App\Core\Events\OrderPaid;
use App\Modules\Abonnements\Services\SubscriptionService;

class ActivateOnOrderPaid
{
    public function __construct(private readonly SubscriptionService $service) {}

    public function handle(OrderPaid $event): void
    {
        $this->service->activateFromOrder($event);
    }
}
