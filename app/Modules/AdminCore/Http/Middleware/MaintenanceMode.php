<?php

declare(strict_types=1);

namespace App\Modules\AdminCore\Http\Middleware;

use App\Core\Settings\SettingsRepository;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Mode maintenance du site (paramètres §13.4) : seul le personnel et la connexion restent accessibles. */
class MaintenanceMode
{
    public function handle(Request $request, Closure $next): Response
    {
        $settings = app(SettingsRepository::class);
        if (! $settings->get('maintenance_enabled')) {
            return $next($request);
        }
        $user = $request->user();
        if (($user !== null && $user->isStaff()) || $request->is('login', 'logout', 'two-factor-challenge', 'admin', 'admin/*', 'up', 'forgot-password', 'reset-password/*')) {
            return $next($request);
        }

        return response((string) ($settings->get('maintenance_message') ?: 'Le site est en maintenance. Merci de revenir dans quelques instants.'), 503);
    }
}
