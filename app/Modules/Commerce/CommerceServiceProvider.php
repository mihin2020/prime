<?php

declare(strict_types=1);

namespace App\Modules\Commerce;

use App\Core\Modules\BaseModuleServiceProvider;
use App\Core\Modules\ModuleRegistry;
use App\Models\User;
use App\Modules\Commerce\Console\ReconcilePaymentsCommand;
use App\Modules\Commerce\Console\RemindInstallmentsCommand;
use App\Modules\Commerce\Gateways\BankTransferGateway;
use App\Modules\Commerce\Gateways\GatewayRegistry;
use App\Modules\Commerce\Gateways\ManualCashGateway;
use App\Modules\Commerce\Gateways\SimulatedMobileMoneyGateway;
use App\Modules\Commerce\Services\CartService;
use Illuminate\Auth\Events\Login;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;

/** Module E-commerce et paiements (CDC §10). */
class CommerceServiceProvider extends BaseModuleServiceProvider
{
    protected string $slug = 'commerce';

    public function register(): void
    {
        $this->app->singleton(GatewayRegistry::class, function (): GatewayRegistry {
            $registry = new GatewayRegistry;
            $registry->register(SimulatedMobileMoneyGateway::KEY, SimulatedMobileMoneyGateway::class);
            $registry->register(BankTransferGateway::KEY, BankTransferGateway::class);
            $registry->register(ManualCashGateway::KEY, ManualCashGateway::class);

            return $registry;
        });
        $this->app->singleton(CartService::class);
    }

    protected function bootModule(): void
    {
        $this->loadViewsFrom($this->modulePath('resources/views'), 'commerce');

        // Compteur de l'icône du panier, lu paresseusement par HandleInertiaRequests.
        $this->app->bind('cart.count', fn (): int => $this->app->make(ModuleRegistry::class)->enabled($this->slug)
            ? $this->app->make(CartService::class)->count()
            : 0);

        // Fusion du panier de session dans le panier sauvegardé à la connexion (ECO-01).
        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User && $this->app->make(ModuleRegistry::class)->enabled($this->slug)) {
                $this->app->make(CartService::class)->mergeSessionInto($event->user);
            }
        });

        if ($this->app->runningInConsole()) {
            $this->commands([ReconcilePaymentsCommand::class, RemindInstallmentsCommand::class]);
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('commerce:reconcile-payments')->dailyAt('02:00')->withoutOverlapping();
            $schedule->command('commerce:remind-installments')->dailyAt('08:00')->withoutOverlapping();
        });
    }
}
