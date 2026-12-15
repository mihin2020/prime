<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Database\Seeders\LocalDataSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Au démarrage du conteneur : charge une seule fois les données locales (voir LocalDataSeeder).
 * Un fichier témoin sur le volume empêche tout second import, qui écraserait les données saisies en ligne.
 */
#[Signature('prime:import-local-data {--force : Réimporter même si l\'import a déjà été fait (écrase la base)}')]
#[Description('Importe une fois les données locales exportées dans database/data/prime-local.sql')]
class ImportLocalData extends Command
{
    public function handle(): int
    {
        $marker = storage_path(LocalDataSeeder::MARKER);

        if (is_file($marker) && ! $this->option('force')) {
            $this->line('Données locales déjà importées ('.trim((string) file_get_contents($marker)).'), rien à faire.');

            return self::SUCCESS;
        }

        $this->call('db:seed', ['--class' => LocalDataSeeder::class, '--force' => true]);

        return self::SUCCESS;
    }
}
