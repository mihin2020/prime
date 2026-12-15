<?php

declare(strict_types=1);

namespace App\Modules\AdminCore\Listeners;

use App\Core\Modules\Module;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/** Journalise les connexions (CDC §20.10) et refuse la connexion d'un compte suspendu. */
class AuditAuth
{
    public function login(Login $event): void
    {
        /** @var User $user */
        $user = $event->user;
        if (($user->getAttributes()['status'] ?? 'active') !== 'active') {
            activity('auth')->event('login_blocked')->causedBy($user)->withProperties(['ip' => request()->ip()])->log('Connexion refusée : compte suspendu');
            Auth::guard($event->guard)->logout();

            throw ValidationException::withMessages(['email' => 'Votre compte est suspendu. Contactez l’équipe PRIME RISE ACADEMY.']);
        }
        activity('auth')->event('login')->causedBy($user)->withProperties(['ip' => request()->ip()])->log('Connexion réussie');
    }

    public function failed(Failed $event): void
    {
        activity('auth')->event('login_failed')->when($event->user !== null, fn ($a) => $a->causedBy($event->user))
            ->withProperties(['ip' => request()->ip(), 'email' => $event->credentials['email'] ?? null])->log('Échec de connexion');
    }

    public function moduleSaved(Module $module): void
    {
        if ($module->wasRecentlyCreated || $module->wasChanged('enabled')) {
            activity('modules')->event($module->enabled ? 'module_enabled' : 'module_disabled')->causedBy(auth()->user())
                ->withProperties(['slug' => $module->slug])->log($module->enabled ? 'Module activé : '.$module->slug : 'Module désactivé : '.$module->slug);
        }
    }
}
