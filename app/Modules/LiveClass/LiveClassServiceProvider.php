<?php

declare(strict_types=1);

namespace App\Modules\LiveClass;

use App\Core\Modules\BaseModuleServiceProvider;
use App\Core\Modules\ModuleRegistry;
use App\Modules\LiveClass\Console\ProcessAttendance;
use App\Modules\LiveClass\Console\SyncRecordings;
use App\Modules\LiveClass\Services\LiveSettings;
use App\Modules\LiveClass\Services\MeetingService;
use App\Modules\Programmes\Events\CohortSessionRescheduled;
use App\Modules\Programmes\Models\CohortSession;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;

/** Module LiveClass : visioconférence par pilotes, présence automatique, enregistrements. */
class LiveClassServiceProvider extends BaseModuleServiceProvider
{
    protected string $slug = 'liveclass';

    protected function bootModule(): void
    {
        $this->commands([SyncRecordings::class, ProcessAttendance::class]);

        $enabled = fn (): bool => app(ModuleRegistry::class)->enabled($this->slug);

        // Report d'une séance : la réunion suit.
        Event::listen(CohortSessionRescheduled::class, function (CohortSessionRescheduled $e) use ($enabled): void {
            $session = CohortSession::query()->find($e->sessionId);
            if ($enabled() && $session !== null) {
                app(MeetingService::class)->reschedule($session);
            }
        });

        // Option « créer les réunions à la génération des séances ».
        Event::listen('eloquent.created: '.CohortSession::class, function (CohortSession $session) use ($enabled): void {
            if ($enabled() && app(LiveSettings::class)->autoCreate()) {
                try {
                    app(MeetingService::class)->createForSession($session);
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        });

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) use ($enabled): void {
            $schedule->command('liveclass:process-attendance')->everyTenMinutes()->withoutOverlapping()->when($enabled);
            $schedule->command('liveclass:sync-recordings')->everyThirtyMinutes()->withoutOverlapping()->when($enabled);
        });
    }
}
