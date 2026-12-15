<?php

declare(strict_types=1);

namespace App\Modules\Organisation\Database\Seeders;

use App\Models\User;
use App\Modules\Organisation\Models\Member;
use App\Modules\Organisation\Models\Organization;
use Illuminate\Database\Seeder;

/** Organisation de démonstration rattachée à organisation@prime.test : 5 collaborateurs dont 2 actifs. */
class OrganisationDemoSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()->where('email', 'organisation@prime.test')->first();
        if ($owner === null || Organization::query()->where('owner_user_id', $owner->id)->exists()) {
            return;
        }

        $org = Organization::query()->create([
            'owner_user_id' => $owner->id, 'name' => 'Mutuelle Wend-Panga', 'sector' => 'Protection sociale',
            'city' => 'Ouagadougou', 'phone' => '+226 70 11 22 33', 'email' => 'contact@wend-panga.example',
        ]);

        $people = [
            ['Salimata Ouédraogo', 'salimata.ouedraogo@wend-panga.test', '+226 70 00 00 01', true],
            ['Boukary Sawadogo', 'boukary.sawadogo@wend-panga.test', '+226 70 00 00 02', true],
            ['Fatoumata Compaoré', 'fatoumata.compaore@wend-panga.test', '+226 70 00 00 03', false],
            ['Idrissa Nikiéma', 'idrissa.nikiema@wend-panga.test', '+226 70 00 00 04', false],
            ['Rasmata Kaboré', 'rasmata.kabore@wend-panga.test', '+226 70 00 00 05', false],
        ];
        foreach ($people as [$name, $email, $phone, $active]) {
            $user = null;
            if ($active) {
                $user = User::query()->firstOrNew(['email' => $email]);
                if (! $user->exists) {
                    $user->fill(['name' => $name, 'phone' => $phone]);
                    $user->password = 'password';
                    $user->email_verified_at = now();
                    $user->save();
                    $user->assignRole('student');
                }
            }
            Member::query()->create([
                'organization_id' => $org->id, 'user_id' => $user?->id, 'name' => $name, 'email' => $email, 'phone' => $phone,
                'role' => 'member', 'status' => $active ? 'active' : 'invited', 'invited_at' => now()->subDays(8), 'joined_at' => $active ? now()->subDays(6) : null,
            ]);
        }
    }
}
