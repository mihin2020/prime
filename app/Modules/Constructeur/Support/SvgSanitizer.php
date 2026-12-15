<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;

/** Nettoyage d'un SVG : suppression des scripts, éléments embarqués, gestionnaires d'événements et liens externes. */
class SvgSanitizer
{
    private const FORBIDDEN = ['script', 'foreignobject', 'iframe', 'object', 'embed', 'audio', 'video', 'use', 'animate', 'set', 'a'];

    /** Renvoie le SVG nettoyé, ou null si le contenu n'est pas un SVG valide. */
    public static function clean(string $svg): ?string
    {
        if (preg_match('/<!(DOCTYPE|ENTITY)/i', $svg)) {
            return null;
        }
        $doc = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $ok = $doc->loadXML($svg, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (! $ok || ! $doc->documentElement || strtolower($doc->documentElement->localName) !== 'svg') {
            return null;
        }

        $xpath = new DOMXPath($doc);
        foreach (iterator_to_array($xpath->query('//*')) as $node) {
            if (! $node instanceof DOMElement || ! $node->parentNode) {
                continue;
            }
            if (in_array(strtolower($node->localName), self::FORBIDDEN, true)) {
                $node->parentNode->removeChild($node);

                continue;
            }
            foreach (iterator_to_array($node->attributes) as $attr) {
                $name = strtolower($attr->nodeName);
                $value = strtolower(trim(preg_replace('/\s+/', '', $attr->nodeValue) ?? ''));
                if (str_starts_with($name, 'on') || str_contains($value, 'javascript:')
                    || (str_contains($name, 'href') && ! str_starts_with($value, '#'))
                    || (in_array($name, ['style', 'fill', 'stroke', 'filter', 'mask', 'clip-path'], true) && str_contains($value, 'url(') && ! preg_match('/url\(#/', $value))) {
                    $node->removeAttributeNode($attr);
                }
            }
        }

        return $doc->saveXML($doc->documentElement) ?: null;
    }
}
