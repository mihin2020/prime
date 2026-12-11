<?php

use Illuminate\Support\Facades\Crypt;

/*
| Aides partagées par les tests du module Site (chargées par require_once,
| le fichier tests/Pest.php étant commun à tous les modules).
*/

if (! function_exists('siteFormToken')) {
    /** Jeton anti-spam émis il y a $secondsAgo secondes. */
    function siteFormToken(float $secondsAgo = 10): string
    {
        return Crypt::encryptString((string) (microtime(true) - $secondsAgo));
    }

    /** Champs anti-spam valides à fusionner dans un envoi de formulaire public. */
    function siteAntiSpam(array $data): array
    {
        return $data + ['website' => '', '_t' => siteFormToken()];
    }
}
