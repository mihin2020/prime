<?php

declare(strict_types=1);

namespace App\Modules\Programmes;

use App\Core\Contracts\PublicFeeds;
use App\Core\Contracts\PurchasableResolver;
use App\Core\Events\OrderPaid;
use App\Core\Events\OrderRefunded;
use App\Core\Events\SeatAssigned;
use App\Core\Modules\BaseModuleServiceProvider;
use App\Core\Modules\ModuleRegistry;
use App\Modules\Programmes\Console\EvaluateCohortCertificates;
use App\Modules\Programmes\Listeners\CancelOnOrderRefunded;
use App\Modules\Programmes\Listeners\EmitLearningCompletedForCohort;
use App\Modules\Programmes\Listeners\EnrollOnOrderPaid;
use App\Modules\Programmes\Listeners\EnrollOnSeatAssigned;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Services\ProgrammeFeeds;
use Illuminate\Console\Scheduling\Schedule;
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
        Event::listen(SeatAssigned::class, EnrollOnSeatAssigned::class);

        // Flux du site public : un module désactivé ne fournit rien.
        $feeds = app(PublicFeeds::class);
        $enabled = fn (): bool => app(ModuleRegistry::class)->enabled($this->slug);
        $feeds->provide('programmes.featured', fn (int $limit): array => $enabled() ? app(ProgrammeFeeds::class)->featured($limit) : []);
        $feeds->provide('cohorts.upcoming', fn (int $limit): array => $enabled() ? app(ProgrammeFeeds::class)->upcoming($limit) : []);

        // Certificats de cohorte (COH-09) : à la clôture d'une cohorte, puis chaque nuit
        // (les notes finales peuvent être saisies après la fin). Commande enregistrée aussi hors
        // console pour le bouton d'administration (Artisan::call).
        Event::listen('eloquent.updated: '.Cohort::class, [EmitLearningCompletedForCohort::class, 'handle']);
        $this->commands([EvaluateCohortCertificates::class]);
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('programmes:evaluate-certificates')->dailyAt('03:00')->withoutOverlapping()
                ->when(fn (): bool => app(ModuleRegistry::class)->enabled($this->slug));
        });
    }
}
