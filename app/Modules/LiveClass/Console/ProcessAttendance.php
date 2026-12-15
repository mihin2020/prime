<?php

declare(strict_types=1);

namespace App\Modules\LiveClass\Console;

use App\Modules\LiveClass\Services\AttendancePoller;
use Illuminate\Console\Command;

class ProcessAttendance extends Command
{
    protected $signature = 'liveclass:process-attendance';

    protected $description = 'Relève la présence des réunions terminées (Google Meet, ou Zoom si le webhook n’est pas arrivé).';

    public function handle(AttendancePoller $poller): int
    {
        $this->info($poller->run().' réunion(s) relevée(s).');

        return self::SUCCESS;
    }
}
