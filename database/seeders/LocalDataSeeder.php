<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Charge les données exportées du poste local (database/data/prime-local.sql).
 * Attention : remplace TOUTES les tables de la base (l'export recrée chaque table).
 *
 *   php artisan db:seed --force                          (en production : appelé par DatabaseSeeder)
 *   php artisan db:seed --class=LocalDataSeeder --force  (directement, n'importe où)
 *
 * Après l'import, un fichier témoin sur le volume empêche le démarrage du conteneur
 * (prime:import-local-data) de recommencer et d'écraser les données saisies en ligne.
 */
class LocalDataSeeder extends Seeder
{
    public const DUMP = 'data/prime-local.sql';

    public const MARKER = 'app/private/.local-data-imported';

    public function run(): void
    {
        $dump = database_path(self::DUMP);

        if (! is_file($dump)) {
            $this->command?->warn('Aucun export local à importer ('.self::DUMP.').');

            return;
        }

        $this->command?->info('Import des données locales ...');

        // mysqldump termine chaque instruction par « ; » en fin de ligne et échappe
        // les retours à la ligne dans les valeurs : on peut donc découper ligne à ligne.
        $statement = '';
        $count = 0;
        foreach (new \SplFileObject($dump) as $line) {
            $statement .= $line;
            if (preg_match('/;\s*$/', (string) $line) === 1) {
                if (trim($statement) !== '') {
                    DB::unprepared($statement);
                    $count++;
                }
                $statement = '';
            }
        }

        $marker = storage_path(self::MARKER);
        @mkdir(dirname($marker), 0775, true);
        file_put_contents($marker, now()->toDateTimeString());

        $this->command?->info("{$count} instructions exécutées.");
    }
}
