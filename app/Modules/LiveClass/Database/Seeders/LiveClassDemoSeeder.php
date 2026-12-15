<?php

declare(strict_types=1);

namespace App\Modules\LiveClass\Database\Seeders;

use App\Modules\LiveClass\Services\LiveSettings;
use Illuminate\Database\Seeder;

/** Démonstration : pilote simulé actif (aucun appel réseau), seuil de présence de 70 %. */
class LiveClassDemoSeeder extends Seeder
{
    public function run(LiveSettings $settings): void
    {
        $settings->set('driver', 'simulated');
        $settings->set('presence_threshold', 70);
        $settings->set('auto_create', false);
    }
}
