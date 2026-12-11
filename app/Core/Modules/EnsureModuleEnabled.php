<?php

declare(strict_types=1);

namespace App\Core\Modules;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware `module:<slug>` : un module désactivé répond 404 (MOD-04).
 */
class EnsureModuleEnabled
{
    public function __construct(private readonly ModuleRegistry $registry) {}

    public function handle(Request $request, Closure $next, string $slug): Response
    {
        abort_unless($this->registry->enabled($slug), 404);

        return $next($request);
    }
}
