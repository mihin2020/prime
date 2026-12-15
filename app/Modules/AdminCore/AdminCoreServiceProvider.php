<?php

declare(strict_types=1);

namespace App\Modules\AdminCore;

use App\Core\Modules\BaseModuleServiceProvider;
use App\Core\Modules\Module;
use App\Modules\AdminCore\Http\Middleware\EnsureAccountActive;
use App\Modules\AdminCore\Http\Middleware\MaintenanceMode;
use App\Modules\AdminCore\Listeners\AuditAuth;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;

/**
 * Module « Administration » : utilisateurs, rôles, paramètres, journal d'audit et profil.
 */
class AdminCoreServiceProvider extends BaseModuleServiceProvider
{
    protected string $slug = 'admin-core';

    protected function bootModule(): void
    {
        // Contrôle de sécurité : appliqué même si le module est désactivé (un compte suspendu reste bloqué).
        // Le noyau HTTP resynchronise les groupes de middleware après le démarrage des fournisseurs :
        // il faut donc passer par lui (et non par le routeur) pour ajouter au groupe « web ».
        $this->app->make(Router::class)->aliasMiddleware('account.active', EnsureAccountActive::class);
        $kernel = $this->app->make(HttpKernel::class);
        $kernel->appendMiddlewareToGroup('web', EnsureAccountActive::class);
        $kernel->appendMiddlewareToGroup('web', MaintenanceMode::class);

        Event::listen(Login::class, [AuditAuth::class, 'login']);
        Event::listen(Failed::class, [AuditAuth::class, 'failed']);
        Event::listen('eloquent.saved: '.Module::class, fn (Module $m) => app(AuditAuth::class)->moduleSaved($m));
    }
}
