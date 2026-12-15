<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Un compte créé avec un mot de passe provisoire doit en choisir un avant d'utiliser la plateforme. */
class EnsurePasswordChosen
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->must_change_password && ! $request->routeIs('password.first', 'password.first.store', 'logout', 'locale')) {
            return to_route('password.first');
        }

        return $next($request);
    }
}
