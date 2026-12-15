<?php

declare(strict_types=1);

namespace App\Modules\Notifications;

use App\Core\Modules\BaseModuleServiceProvider;
use App\Core\Modules\ModuleRegistry;
use App\Modules\Notifications\Console\SendSessionReminders;
use App\Modules\Notifications\Listeners\NotifySessionRescheduled;
use App\Modules\Notifications\Listeners\SendWelcomeMail;
use App\Modules\Programmes\Events\CohortSessionRescheduled;
use Illuminate\Auth\Events\Verified;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

/**
 * Module « Notifications, annonces et support » (CDC §12).
 */
class NotificationsServiceProvider extends BaseModuleServiceProvider
{
    protected string $slug = 'notifications';

    protected function bootModule(): void
    {
        $enabled = fn (): bool => app(ModuleRegistry::class)->enabled($this->slug);

        // Compteur de la cloche (AppLayout) : 0 si le module est désactivé.
        Inertia::share('unreadNotifications', fn (): int => $enabled() && auth()->check() && Schema::hasTable('notifications')
            ? auth()->user()->unreadNotifications()->count() : 0);

        Event::listen(Verified::class, function (Verified $event) use ($enabled): void {
            if ($enabled()) {
                app(SendWelcomeMail::class)->handle($event);
            }
        });
        Event::listen(CohortSessionRescheduled::class, function (CohortSessionRescheduled $event) use ($enabled): void {
            if ($enabled()) {
                app(NotifySessionRescheduled::class)->handle($event);
            }
        });

        $this->commands([SendSessionReminders::class]);
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) use ($enabled): void {
            $schedule->command('notifications:send-session-reminders')->everyFifteenMinutes()->withoutOverlapping()->when($enabled);
        });
    }
}
