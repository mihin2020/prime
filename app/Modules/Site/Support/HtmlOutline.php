<?php

declare(strict_types=1);

namespace App\Modules\Site\Support;

use Dom\HTMLDocument;
use Illuminate\Support\Str;

/**
 * Sommaire automatique d'un article (BLG-02) : ajoute un identifiant aux
 * titres h2/h3 d'un HTML déjà purifié et renvoie la liste des entrées.
 */
class HtmlOutline
{
    /**
     * @return array{html: string, toc: array<int, array{id: string, text: string, level: int}>}
     */
    public static function build(string $html): array
    {
        if (trim($html) === '') {
            return ['html' => '', 'toc' => []];
        }

        $doc = HTMLDocument::createFromString('<!DOCTYPE html><html><body>'.$html.'</body></html>', LIBXML_NOERROR);
        $toc = [];
        $used = [];

        foreach ($doc->querySelectorAll('h2, h3') as $heading) {
            $text = trim((string) $heading->textContent);
            if ($text === '') {
                continue;
            }
            $base = Str::slug($text) ?: 'section';
            $id = $base;
            $n = 2;
            while (isset($used[$id])) {
                $id = $base.'-'.$n++;
            }
            $used[$id] = true;
            $heading->setAttribute('id', $id);
            $toc[] = ['id' => $id, 'text' => $text, 'level' => $heading->localName === 'h2' ? 2 : 3];
        }

        return ['html' => (string) $doc->body?->innerHTML, 'toc' => $toc];
    }
}
