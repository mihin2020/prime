<?php

declare(strict_types=1);

namespace App\Modules\Programmes;

use App\Core\Contracts\PublicFeeds;
use App\Core\Contracts\PurchasableResolver;
use App\Core\Events\OrderPaid;
use App\Core\Events\OrderRefunded;
use App\Core\Modules\BaseModuleServiceProvider;
use App\Core\Modules\ModuleRegistry;
use App\Modules\Programmes\Listeners\CancelOnOrderRefunded;
use App\Modules\Programmes\Listeners\EnrollOnOrderPaid;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Services\ProgrammeFeeds;
use Illuminate\Support\Facades\Event;

/**
 * Module « Programmes certifiants et cohortes » (CDC §16.10).
 */
class ProgrammesServiceProvider extends BaseModuleServiceProvider
{
    protected string $slug = 'programmes';

    protected function bootModule(): void
    {
        app(PurchasableResolver::class)->register(Cohort::PURCHASABLE_TYPE, Cohort::class);

        Event::listen(OrderPaid::class, EnrollOnOrderPaid::class);
        Event::listen(OrderRefunded::class, CancelOnOrderRefunded::class);

        // Flux du site public : un module désactivé ne fournit rien.
        $feeds = app(PublicFeeds::class);
        $enabled = fn (): bool => app(ModuleRegistry::class)->enabled($this->slug);
        $feeds->provide('programmes.featured', fn (int $limit): array => $enabled() ? app(ProgrammeFeeds::class)->featured($limit) : []);
        $feeds->provide('cohorts.upcoming', fn (int $limit): array => $enabled() ? app(ProgrammeFeeds::class)->upcoming($limit) : []);
    }
}
