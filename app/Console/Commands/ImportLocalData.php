<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Charge une seule fois les données exportées du poste local (database/data/prime-local.sql)
 * dans la base de production. Un fichier témoin sur le volume empêche tout second import,
 * qui écraserait les données saisies en ligne.
 */
#[Signature('prime:import-local-data {--force : Réimporter même si l\'import a déjà été fait (écrase la base)}')]
#[Description('Importe une fois les données locales exportées dans database/data/prime-local.sql')]
class ImportLocalData extends Command
{
    public function handle(): int
    {
        $dump = database_path('data/prime-local.sql');
        $marker = storage_path('app/private/.local-data-imported');

        if (! is_file($dump)) {
            $this->line('Aucun export local à importer.');

            return self::SUCCESS;
        }

        if (is_file($marker) && ! $this->option('force')) {
            $this->line('Données locales déjà importées ('.trim((string) file_get_contents($marker)).'), rien à faire.');

            return self::SUCCESS;
        }

        $this->info('Import des données locales ...');

        // mysqldump termine chaque instruction par « ; » en fin de ligne et échappe
        // les retours à la ligne dans les valeurs : on peut donc découper ligne à ligne.
        $statement = '';
        $count = 0;
        foreach (new \SplFileObject($dump) as $line) {
            $statement .= $line;
            if (preg_match('/;\s*$/', $line) === 1) {
                if (trim($statement) !== '') {
                    DB::unprepared($statement);
                    $count++;
                }
                $statement = '';
            }
        }

        @mkdir(dirname($marker), 0775, true);
        file_put_contents($marker, now()->toDateTimeString());

        $this->info("{$count} instructions exécutées.");

        return self::SUCCESS;
    }
}
