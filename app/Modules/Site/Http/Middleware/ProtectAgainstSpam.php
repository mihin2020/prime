<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Middleware;

use App\Modules\Site\Support\FormGuard;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuse les envois de formulaires publics qui ressemblent à des robots (FORM-05).
 * Aucune donnée n'est enregistrée ; le motif est journalisé sans donnée personnelle.
 */
class ProtectAgainstSpam
{
    public function handle(Request $request, Closure $next, string $bag = 'default'): Response
    {
        $reason = FormGuard::reject($request);

        if ($reason !== null) {
            Log::info('Formulaire public refusé par l’anti-spam', ['route' => $request->route()?->getName(), 'reason' => $reason]);

            throw ValidationException::withMessages([
                'form' => $reason === 'expired'
                    ? 'La page est restée ouverte trop longtemps. Rechargez-la puis renvoyez le formulaire.'
                    : 'Votre envoi n’a pas pu être accepté. Patientez quelques secondes puis réessayez.',
            ])->errorBag($bag);
        }

        return $next($request);
    }
}
