<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Console;

use App\Modules\Notifications\Services\SessionReminders;
use Illuminate\Console\Command;

class SendSessionReminders extends Command
{
    protected $signature = 'notifications:send-session-reminders';

    protected $description = 'Envoie les rappels de séance (24 h et 1 h avant), une seule fois par inscrit.';

    public function handle(SessionReminders $reminders): int
    {
        $this->info($reminders->run().' rappel(s) envoyé(s).');

        return self::SUCCESS;
    }
}
