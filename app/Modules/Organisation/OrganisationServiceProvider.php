<?php

declare(strict_types=1);

namespace App\Modules\Organisation;

use App\Core\Events\OrderPaid;
use App\Core\Modules\BaseModuleServiceProvider;
use App\Modules\Organisation\Listeners\AssignSeatsOnOrderPaid;
use Illuminate\Support\Facades\Event;

/**
 * Module « Espace organisation » (CDC §11.2, §16.10) : collaborateurs, inscriptions de groupe, suivi.
 */
class OrganisationServiceProvider extends BaseModuleServiceProvider
{
    protected string $slug = 'organisation';

    protected function bootModule(): void
    {
        Event::listen(OrderPaid::class, AssignSeatsOnOrderPaid::class);
    }
}
