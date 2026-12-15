<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Comptes de démonstration, uniquement en local. Mot de passe commun : PrimeRise2027!
 * Les modules ajoutent leurs propres données de démonstration dans leurs seeders.
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'PrimeRise2027!';

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Les données de démonstration sont interdites en production.');
        }

        $accounts = [
            ['admin@prime.test', 'Aissata Aisha BELEM', 'super-admin'],
            ['formatrice@prime.test', 'Aissata Aisha BELEM (formatrice)', 'instructor'],
            ['organisation@prime.test', 'Mutuelle Wend-Panga', 'organization'],
            ['apprenant@prime.test', 'Awa Ouédraogo', 'student'],
        ];

        foreach ($accounts as [$email, $name, $role]) {
            $user = User::query()->firstOrCreate(['email' => $email], ['name' => $name, 'password' => self::PASSWORD]);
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
    }
}
