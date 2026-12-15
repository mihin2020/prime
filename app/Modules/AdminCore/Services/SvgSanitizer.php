<?php

declare(strict_types=1);

namespace App\Modules\AdminCore\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;

/** Nettoie un SVG téléversé : supprime scripts, objets externes, gestionnaires d'événements et liens dangereux. */
class SvgSanitizer
{
    private const FORBIDDEN = ['script', 'foreignobject', 'iframe', 'object', 'embed', 'audio', 'video', 'use', 'animate', 'set', 'handler'];

    public function clean(string $svg): ?string
    {
        if (preg_match('/<!DOCTYPE|<!ENTITY/i', $svg)) {
            return null;
        }
        $doc = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $ok = $doc->loadXML($svg, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (! $ok || $doc->documentElement === null || strtolower($doc->documentElement->localName) !== 'svg') {
            return null;
        }

        $xpath = new DOMXPath($doc);
        foreach (iterator_to_array($xpath->query('//*')) as $node) {
            /** @var DOMElement $node */
            if ($node->parentNode === null) {
                continue;
            }
            if (in_array(strtolower($node->localName), self::FORBIDDEN, true)) {
                $node->parentNode->removeChild($node);

                continue;
            }
            foreach (iterator_to_array($node->attributes) as $attr) {
                $name = strtolower($attr->nodeName);
                $value = strtolower(trim(preg_replace('/\s+/', '', $attr->nodeValue) ?? ''));
                $external = in_array($name, ['href', 'xlink:href', 'src'], true) && ! str_starts_with($value, '#');
                if (str_starts_with($name, 'on') || $external || str_contains($value, 'javascript:') || str_contains($value, 'data:text')) {
                    $node->removeAttributeNode($attr);
                }
            }
        }

        return $doc->saveXML($doc->documentElement);
    }
}
