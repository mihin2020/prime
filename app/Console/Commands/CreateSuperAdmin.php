<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Core\Permissions\PermissionCatalog;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Création du premier super-administrateur en console, avec un mot de passe fort
 * choisi à ce moment-là : aucun compte par défaut n'existe en production (EXC-02, SEC-AUTH-10).
 */
#[Signature('prime:create-admin {email} {--name=}')]
#[Description('Crée un compte super-administrateur')]
class CreateSuperAdmin extends Command
{
    public function handle(PermissionCatalog $catalog): int
    {
        $email = mb_strtolower((string) $this->argument('email'));
        $name = $this->option('name') ?: $this->ask('Prénom et nom');
        $password = $this->secret('Mot de passe (12 caractères minimum)');

        $validator = Validator::make(compact('email', 'name', 'password'), [
            'email' => ['required', 'email', 'unique:users,email'],
            'name' => ['required', 'string', 'max:160'],
            'password' => ['required', Password::min(12)->letters()->numbers()->symbols()],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $catalog->sync();
        $user = User::create(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole('super-admin');

        $this->info("Super-administrateur créé : {$email}. La double authentification lui sera demandée à la première connexion.");

        return self::SUCCESS;
    }
}
