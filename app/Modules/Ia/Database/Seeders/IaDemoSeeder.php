<?php

declare(strict_types=1);

namespace App\Modules\Ia\Database\Seeders;

use App\Modules\Ia\Services\AiSettings;
use App\Modules\Ia\Services\Features;
use Illuminate\Database\Seeder;

/** Démonstration : IA activée avec le pilote simulé (aucun appel réseau). */
class IaDemoSeeder extends Seeder
{
    public function run(AiSettings $settings): void
    {
        $settings->set('enabled', true);
        $settings->set('driver', 'simulated');
        $settings->set('features', array_keys(Features::LABELS));
    }
}
