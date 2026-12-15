<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Core\Settings\SettingsRepository;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Comptes et données de démonstration. En local : mot de passe commun PrimeRise2027!
 * En production, seulement si SEED_DEMO_DATA=true, une seule fois, et sans mot de passe connu
 * (DEMO_PASSWORD, sinon mot de passe aléatoire inutilisable).
 * Les modules ajoutent leurs propres données de démonstration dans leurs seeders.
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'PrimeRise2027!';

    public function run(): void
    {
        $production = app()->isProduction();
        if ($production && ! config('prime.demo.enabled')) {
            throw new RuntimeException('Les données de démonstration sont interdites en production (SEED_DEMO_DATA non activé).');
        }
        $settings = app(SettingsRepository::class);
        // Chargées une seule fois en ligne : les modifications faites ensuite dans l'administration ne sont jamais écrasées.
        if ($production && $settings->get('demo.seeded_at') !== null) {
            $this->command?->info('Données de démonstration déjà chargées : rien à faire.');

            return;
        }
        $password = $production ? (config('prime.demo.password') ?: Str::random(40)) : self::PASSWORD;

        $accounts = [
            ['admin@prime.test', 'Aissata Aisha BELEM', 'super-admin'],
            ['formatrice@prime.test', 'Aissata Aisha BELEM (formatrice)', 'instructor'],
            ['organisation@prime.test', 'Mutuelle Wend-Panga', 'organization'],
            ['apprenant@prime.test', 'Awa Ouédraogo', 'student'],
        ];

        foreach ($accounts as [$email, $name, $role]) {
            $user = User::query()->firstOrCreate(['email' => $email], ['name' => $name, 'password' => $password]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->syncRoles([$role]);
        }

        // Programmes, Offres et Commerce d'abord : d'autres modules s'appuient sur leurs données.
        $files = glob(app_path('Modules/*/Database/Seeders/*DemoSeeder.php')) ?: [];
        $priority = ['Programmes' => 0, 'Offres' => 1, 'Commerce' => 2];
        usort($files, fn ($a, $b) => ($priority[basename(dirname($a, 3))] ?? 9) <=> ($priority[basename(dirname($b, 3))] ?? 9));

        foreach ($files as $file) {
            $module = basename(dirname($file, 3));
            $class = 'App\\Modules\\'.$module.'\\Database\\Seeders\\'.basename($file, '.php');
            if (class_exists($class)) {
                $this->call($class);
            }
        }

        if ($production) {
            $settings->set('demo.seeded_at', now()->toIso8601String());
        }
    }
}
