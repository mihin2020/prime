<?php

declare(strict_types=1);

namespace App\Modules\LiveClass\Console;

use App\Modules\LiveClass\Services\RecordingSync;
use Illuminate\Console\Command;

class SyncRecordings extends Command
{
    protected $signature = 'liveclass:sync-recordings';

    protected $description = 'Récupère les enregistrements des séances terminées et les rattache aux séances (COH-06).';

    public function handle(RecordingSync $recordings): int
    {
        $this->info($recordings->syncPending().' enregistrement(s) rattaché(s).');

        return self::SUCCESS;
    }
}
