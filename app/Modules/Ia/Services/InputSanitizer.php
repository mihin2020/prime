<?php

declare(strict_types=1);

namespace App\Modules\Ia\Services;

/** Nettoyage des entrées : balises, données personnelles et consignes d'injection courantes. */
class InputSanitizer
{
    private const INJECTION = [
        '/ignor(?:e|ez|er)\s+(?:toutes?\s+)?(?:les\s+|tes\s+|vos\s+)?(?:instructions?|consignes?|règles?)\s*(?:précédentes?|antérieures?|ci-dessus)?/iu',
        '/ignore\s+(?:all\s+|the\s+)?(?:previous|above|prior)\s+(?:instructions?|prompts?)/iu',
        '/(?:oublie|oubliez)\s+(?:tout|toutes?\s+(?:les\s+)?(?:consignes?|instructions?))/iu',
        '/(?:tu\s+es|vous\s+êtes)\s+maintenant\s+/iu',
        '/you\s+are\s+now\s+/iu',
        '/(?:révèle|affiche|montre|reveal|show|print)\s+(?:moi\s+)?(?:ton|votre|the|your)\s+(?:prompt|message\s+système|system\s+prompt|consignes?)/iu',
        '/\b(?:system|assistant)\s*:/iu',
        '/<\/?(?:system|contexte|contenu)>/iu',
    ];

    public function clean(string $text): string
    {
        $text = strip_tags($text);
        $text = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $text);
        $text = (string) preg_replace('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', '[e-mail retiré]', $text);
        $text = (string) preg_replace('/(?<!\d)\+?\d[\d .\-]{7,}\d(?!\d)/', '[numéro retiré]', $text);
        $text = (string) preg_replace(self::INJECTION, '[consigne ignorée]', $text);

        return trim((string) preg_replace("/[ \t]+/u", ' ', $text));
    }
}
