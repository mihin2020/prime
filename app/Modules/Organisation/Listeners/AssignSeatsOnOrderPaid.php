<?php

declare(strict_types=1);

namespace App\Modules\Organisation\Listeners;

use App\Core\Events\OrderPaid;
use App\Core\Modules\ModuleRegistry;
use App\Modules\Organisation\Services\SeatService;

/** Commande payée : affecte les places achetées par une organisation. */
class AssignSeatsOnOrderPaid
{
    public function __construct(private readonly SeatService $seats) {}

    public function handle(OrderPaid $event): void
    {
        if (! app(ModuleRegistry::class)->enabled('organisation')) {
            return;
        }
        $this->seats->fulfil($event);
    }
}
