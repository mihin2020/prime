<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Support;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Stevebauman\Purify\Facades\Purify;

/**
 * Valide et assainit l'arbre de blocs d'une page (CDC §7.6, §20.9) :
 * liste blanche des types et propriétés, texte brut nettoyé, texte riche purifié,
 * URLs limitées à http(s), mailto, tel, chemins relatifs et ancres.
 */
final class BlockSanitizer
{
    private const MAX_TOP = 150;

    private const MAX_CHILDREN = 60;

    private int $total = 0;

    /**
     * @param  array<int, string>  $allowedHtmlIds  identifiants de blocs HTML déjà enregistrés (conservables sans être super-administrateur)
     */
    public function __construct(private readonly bool $canHtml = false, private readonly array $allowedHtmlIds = []) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function clean(mixed $blocks): array
    {
        if (! is_array($blocks) || ! array_is_list($blocks)) {
            $this->fail('Le contenu de la page doit être une liste de blocs.');
        }
        if (count($blocks) > self::MAX_TOP) {
            $this->fail('Une page ne peut pas dépasser '.self::MAX_TOP.' blocs.');
        }

        return array_map(fn ($b) => $this->block($b, 0), $blocks);
    }

    /** @return array<string, mixed> */
    private function block(mixed $block, int $depth): array
    {
        if (! is_array($block)) {
            $this->fail('Bloc invalide.');
        }
        if (++$this->total > 800) {
            $this->fail('Trop de blocs dans la page.');
        }
        $unknown = array_diff(array_keys($block), ['id', 'type', 'props', 'style', 'children', 'slot', 'hidden']);
        if ($unknown !== []) {
            $this->fail('Clé interdite dans un bloc : « '.implode(', ', $unknown).' ».');
        }

        $type = $block['type'] ?? null;
        if (! is_string($type) || ! isset(BlockCatalog::widgets()[$type])) {
            $this->fail('Type de bloc inconnu : « '.(is_scalar($type) ? (string) $type : '?').' ».');
        }

        $id = isset($block['id']) && is_string($block['id']) && preg_match('/^[A-Za-z0-9_-]{1,40}$/', $block['id'])
            ? $block['id'] : Str::lower(Str::random(10));

        if (BlockCatalog::isRestricted($type) && ! $this->canHtml && ! in_array($id, $this->allowedHtmlIds, true)) {
            $this->fail('Le bloc « Code HTML » est réservé au super-administrateur.');
        }
        if ($type === 'page_part' && $depth > 0) {
            $this->fail('Une section d’origine ne peut pas être placée dans un conteneur.');
        }

        $props = $this->props(BlockCatalog::fields($type), $block['props'] ?? [], $type);
        if ($type === 'video') {
            $props['embed'] = $this->embed((string) ($props['url'] ?? ''));
        }

        $out = [
            'id' => $id,
            'type' => $type,
            'props' => (object) $props,
            'style' => (object) $this->props(BlockCatalog::style(), $block['style'] ?? [], 'style'),
            'hidden' => (bool) ($block['hidden'] ?? false),
            'children' => [],
        ];

        $children = $block['children'] ?? [];
        if ($children !== []) {
            if (! BlockCatalog::isContainer($type)) {
                $this->fail('Seuls les conteneurs et les colonnes peuvent contenir d’autres blocs.');
            }
            if ($depth >= BlockCatalog::maxDepth() || ! is_array($children) || ! array_is_list($children) || count($children) > self::MAX_CHILDREN) {
                $this->fail('Trop de niveaux de conteneurs ou trop de blocs dans un conteneur.');
            }
            $out['children'] = array_map(function ($child) use ($depth) {
                $clean = $this->block($child, $depth + 1);
                $clean['slot'] = max(0, min(5, (int) ($child['slot'] ?? 0)));

                return $clean;
            }, $children);
        }

        return $out;
    }

    /**
     * @param  array<string, array<string, mixed>>  $schema
     * @return array<string, mixed>
     */
    private function props(array $schema, mixed $input, string $where): array
    {
        if (is_object($input)) {
            $input = (array) $input;
        }
        if (! is_array($input) || ($input !== [] && array_is_list($input))) {
            $this->fail("Propriétés invalides pour « $where ».");
        }
        // « embed » est dérivé par le serveur : toute valeur reçue est ignorée.
        $unknown = array_diff(array_keys($input), array_keys($schema), $where === 'video' ? ['embed'] : []);
        if ($unknown !== []) {
            $this->fail('Propriété interdite pour « '.$where.' » : « '.implode(', ', $unknown).' ».');
        }

        $out = [];
        foreach ($schema as $key => $field) {
            if (! array_key_exists($key, $input)) {
                continue;
            }
            // Un réglage vidé n'est pas enregistré : la valeur par défaut s'applique.
            if (($where === 'style' || $field['kind'] === 'number') && ($input[$key] === null || $input[$key] === '')) {
                continue;
            }
            $out[$key] = $this->value($field, $input[$key], $where.'.'.$key);
        }

        return $out;
    }

    /** @param  array<string, mixed>  $field */
    private function value(array $field, mixed $value, string $path): mixed
    {
        switch ($field['kind']) {
            case 'text':
                return Str::limit(trim(strip_tags($this->scalar($value, $path))), 400, '');
            case 'textarea':
                return Str::limit(trim(strip_tags($this->scalar($value, $path))), 5000, '');
            case 'rich':
            case 'code':
                return Purify::config('builder')->clean(Str::limit(trim($this->scalar($value, $path)), 40000, ''));
            case 'url':
            case 'media':
                return self::safeUrl($this->scalar($value, $path));
            case 'number':
                return max($field['min'], min($field['max'], (int) $this->scalar($value, $path)));
            case 'toggle':
                return filter_var($value, FILTER_VALIDATE_BOOLEAN);
            case 'select':
                $v = $this->scalar($value, $path);
                $allowed = array_column($field['options'], 'value');
                $v = in_array($v, $allowed, true) ? $v : $allowed[0];

                return empty($field['int']) ? $v : (int) $v;
            case 'color':
                $v = trim($this->scalar($value, $path));

                return preg_match('/^(#[0-9a-f]{3,8}|rgba?\([\d.,% ]{5,40}\)|transparent)$/i', $v) ? $v : '';
            case 'icon':
                $v = $this->scalar($value, $path);

                return preg_match('/^[a-z0-9-]{0,40}$/', $v) ? $v : 'star';
            case 'id':
            case 'form':
                $v = $this->scalar($value, $path);

                return preg_match('/^[A-Za-z0-9_-]{0,40}$/', $v) ? $v : '';
            case 'datetime':
                $v = $this->scalar($value, $path);

                return preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $v) ? $v : '';
            case 'css':
                return $this->css($this->scalar($value, $path));
            case 'list':
                if (! is_array($value) || ! array_is_list($value) || count($value) > $field['maxItems']) {
                    $this->fail("Liste invalide : « $path ».");
                }
                $schema = array_column($field['item'], null, 'key');

                return array_map(fn ($item) => (object) $this->props($schema, $item, $path), $value);
        }
        $this->fail("Règle inconnue pour « $path ».");
    }

    /** CSS d'un bloc : propriétés et sélecteurs internes seulement, sans ressource externe ni sortie du bloc. */
    private function css(string $css): string
    {
        $css = trim((string) preg_replace('~/\*.*?\*/~s', '', Str::limit($css, 4000, '')));
        if (preg_match('~[<\\\\@]|url\s*\(|expression|javascript:|behavior|-moz-binding~i', $css)) {
            $this->fail('CSS personnalisé refusé : adresses externes, « @ », « < » et « \\ » ne sont pas autorisés.');
        }
        $depth = 0;
        foreach (str_split($css) as $char) {
            $depth += ['{' => 1, '}' => -1][$char] ?? 0;
            if ($depth < 0) {
                break;
            }
        }
        if ($depth !== 0) {
            $this->fail('CSS personnalisé refusé : une accolade n’est pas fermée.');
        }

        return $css;
    }

    private function scalar(mixed $value, string $path): string
    {
        if ($value === null) {
            return '';
        }
        if (! is_scalar($value)) {
            $this->fail("Valeur invalide : « $path ».");
        }

        return (string) $value;
    }

    /** Seuls http(s), mailto, tel, chemins relatifs et ancres sont conservés ; le reste est vidé. */
    public static function safeUrl(string $url): string
    {
        $url = preg_replace('/[\x00-\x20\x7F]+/u', '', $url) ?? '';
        if ($url === '' || mb_strlen($url) > 500) {
            return '';
        }

        return preg_match('~^(https?://[^/\s]|mailto:[^\s]|tel:[+0-9().-]+$|/(?!/)|#)~i', $url) ? $url : '';
    }

    private function embed(string $url): string
    {
        if (preg_match('~^https://(?:www\.)?(?:youtube\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/'.$m[1];
        }
        if (preg_match('~^https://(?:www\.)?vimeo\.com/(\d{5,12})~', $url, $m)) {
            return 'https://player.vimeo.com/video/'.$m[1].'?dnt=1';
        }

        return '';
    }

    /** @return never */
    private function fail(string $message): void
    {
        throw ValidationException::withMessages(['blocks' => $message]);
    }
}
