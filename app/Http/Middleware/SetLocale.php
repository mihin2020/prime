<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Symfony\Component\HttpFoundation\Response;

/** Langue de la page : choix du visiteur, sinon langue du compte, sinon français. */
class SetLocale
{
    public const LOCALES = ['fr', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookie('locale') ?? $request->user()?->locale;
        app()->setLocale(in_array($locale, self::LOCALES, true) ? $locale : 'fr');
        // Les documents officiels (attestations, factures, devis) restent rédigés en français.
        Date::setLocale('fr');

        return $next($request);
    }
}
