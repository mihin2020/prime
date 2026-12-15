<?php

declare(strict_types=1);

namespace App\Modules\Crm\Console;

use App\Modules\Crm\Services\PipelineImporter;
use Illuminate\Console\Command;

class ImportQuoteRequests extends Command
{
    protected $signature = 'crm:import-quote-requests';

    protected $description = 'Crée le dossier client de chaque demande de devis du site (sans doublon).';

    public function handle(PipelineImporter $importer): int
    {
        $this->info($importer->import().' dossier(s) créé(s).');

        return self::SUCCESS;
    }
}
