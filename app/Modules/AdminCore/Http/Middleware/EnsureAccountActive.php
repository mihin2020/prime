<?php

declare(strict_types=1);

namespace App\Modules\AdminCore\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Déconnecte immédiatement un compte suspendu ou anonymisé, même avec une session ouverte (CDC §4). */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user !== null && ($user->getAttributes()['status'] ?? 'active') !== 'active') {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                abort(401, 'Compte suspendu.');
            }

            return redirect()->route('login')->with('error', 'Votre compte est suspendu. Contactez l’équipe PRIME RISE ACADEMY.');
        }

        return $next($request);
    }
}
