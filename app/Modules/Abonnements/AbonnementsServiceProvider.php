<?php

declare(strict_types=1);

namespace App\Modules\Abonnements;

use App\Core\Contracts\PurchasableResolver;
use App\Core\Events\OrderPaid;
use App\Core\Events\OrderRefunded;
use App\Core\Modules\BaseModuleServiceProvider;
use App\Core\Modules\ModuleRegistry;
use App\Modules\Abonnements\Console\RenewSubscriptions;
use App\Modules\Abonnements\Listeners\ActivateOnOrderPaid;
use App\Modules\Abonnements\Listeners\EndOnOrderRefunded;
use App\Modules\Abonnements\Models\Plan;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;

/** Module Abonnements (CDC §15.2) : formules, reconduction, accès aux cours inclus. */
class AbonnementsServiceProvider extends BaseModuleServiceProvider
{
    protected string $slug = 'abonnements';

    protected function bootModule(): void
    {
        app(PurchasableResolver::class)->register(Plan::PURCHASABLE_TYPE, Plan::class);

        Event::listen(OrderPaid::class, ActivateOnOrderPaid::class);
        Event::listen(OrderRefunded::class, EndOnOrderRefunded::class);

        $this->commands([RenewSubscriptions::class]);
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('abonnements:renew')->dailyAt('04:00')->withoutOverlapping()
                ->when(fn (): bool => app(ModuleRegistry::class)->enabled($this->slug));
        });
    }
}
