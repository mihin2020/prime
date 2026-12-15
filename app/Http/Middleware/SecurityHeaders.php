<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * En-têtes de sécurité de base (SEC-HTTP-03). La CSP stricte avec nonces
 * sera ajoutée avant la mise en production (lot 9).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // Seul l'éditeur de pages affiche le site dans un cadre, sur la même adresse.
        $canvas = $request->query('constructeur') !== null && $request->user()?->can('builder.page.view');
        $response->headers->set('X-Frame-Options', $canvas ? 'SAMEORIGIN' : 'DENY');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        return $response;
    }
}
