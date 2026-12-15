<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Core\Permissions\PermissionCatalog;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Données de référence (rôles, permissions). Les données de démonstration
     * ne sont chargées qu'en local (EXC-02 : aucun compte par défaut en production).
     */
    public function run(): void
    {
        // En ligne : reprend les données du poste local (database/data/prime-local.sql).
        // Jamais en local ni dans les tests : l'import remplace toutes les tables.
        if (! app()->environment('local', 'testing')) {
            $this->call(LocalDataSeeder::class);
        }

        app(PermissionCatalog::class)->sync();

        if (app()->environment('local', 'testing') || config('prime.demo.enabled')) {
            $this->call(DemoSeeder::class);
        }
    }
}
