<?php

declare(strict_types=1);

namespace App\Modules\Site\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

/**
 * Protection anti-spam des formulaires publics (FORM-05) :
 *  - champ piège `website` qui doit rester vide (invisible pour un humain) ;
 *  - jeton chiffré `_t` contenant l'heure d'affichage du formulaire : l'envoi
 *    est refusé s'il intervient moins de 3 secondes après (robot) ou plus de 24 h après.
 * La limitation de débit est assurée par le limiteur `site-forms`.
 */
class FormGuard
{
    public const HONEYPOT = 'website';

    public const TOKEN = '_t';

    public const MIN_SECONDS = 3;

    public const MAX_SECONDS = 86400;

    public static function token(): string
    {
        return Crypt::encryptString((string) microtime(true));
    }

    /**
     * Renvoie le motif du refus, ou null si l'envoi est acceptable.
     */
    public static function reject(Request $request): ?string
    {
        if (filled($request->input(self::HONEYPOT))) {
            return 'honeypot';
        }

        try {
            $issuedAt = (float) Crypt::decryptString((string) $request->input(self::TOKEN));
        } catch (DecryptException) {
            return 'token';
        }

        $elapsed = microtime(true) - $issuedAt;
        if ($elapsed < self::MIN_SECONDS) {
            return 'too_fast';
        }
        if ($elapsed > self::MAX_SECONDS) {
            return 'expired';
        }

        return null;
    }
}
