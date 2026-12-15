<?php

declare(strict_types=1);

namespace App\Modules\Crm;

use App\Core\Modules\BaseModuleServiceProvider;
use App\Core\Modules\ModuleRegistry;
use App\Modules\Crm\Console\ImportQuoteRequests;
use App\Modules\Crm\Services\PipelineImporter;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;

/**
 * Module CRM : organisations, pipeline des prospects, devis chiffrés et missions (CDC §16.1, §16.2).
 */
class CrmServiceProvider extends BaseModuleServiceProvider
{
    protected string $slug = 'crm';

    protected function bootModule(): void
    {
        $this->commands([ImportQuoteRequests::class]);

        // Chaque demande de devis du site devient une opportunité (nom d'événement en chaîne : le module Site n'est pas importé).
        Event::listen('eloquent.created: App\\Modules\\Site\\Models\\QuoteRequest', function ($quoteRequest): void {
            if (app(ModuleRegistry::class)->enabled($this->slug) && isset($quoteRequest->id)) {
                app(PipelineImporter::class)->import((int) $quoteRequest->id);
            }
        });

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('crm:import-quote-requests')->hourly()->withoutOverlapping()
                ->when(fn (): bool => app(ModuleRegistry::class)->enabled($this->slug));
        });
    }
}
