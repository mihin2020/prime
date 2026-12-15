<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Support;

/**
 * Liste blanche des blocs, de leurs propriétés et de leurs styles (CDC §7.3 et §7.6).
 * Source unique : `catalog.json`, lu aussi par l'éditeur. Tout ce qui n'y figure pas est rejeté.
 */
final class BlockCatalog
{
    /** Clé du flux PublicFeeds alimentant chaque bloc dynamique. */
    public const FEEDS = [
        'cohorts' => 'cohorts.upcoming',
        'programmes' => 'programmes.featured',
        'courses' => 'courses.featured',
        'posts' => 'blog.latest',
        'sectors' => 'sectors.all',
        'formulas' => 'formulas.featured',
        'services' => 'services.featured',
    ];

    /** @var array<string, mixed>|null */
    private static ?array $data = null;

    /** @return array<string, mixed> */
    private static function data(): array
    {
        return self::$data ??= json_decode((string) file_get_contents(dirname(__DIR__).'/catalog.json'), true, 32, JSON_THROW_ON_ERROR);
    }

    public static function maxDepth(): int
    {
        return (int) self::data()['maxDepth'];
    }

    /** @return array<string, array<string, mixed>> type => définition */
    public static function widgets(): array
    {
        static $map = null;

        return $map ??= array_column(self::data()['widgets'], null, 'type');
    }

    /** @return array<string, array<string, mixed>> propriété => champ */
    public static function fields(string $type): array
    {
        return array_column(self::widgets()[$type]['fields'], null, 'key');
    }

    /**
     * Styles : les champs réglables par écran ont aussi une valeur tablette (`_t`) et mobile (`_m`).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function style(): array
    {
        static $map = null;
        if ($map === null) {
            $map = [];
            foreach (self::data()['style'] as $group) {
                foreach ($group['fields'] as $field) {
                    $map[$field['key']] = $field;
                    if (! empty($field['responsive'])) {
                        $map[$field['key'].'_t'] = $field;
                        $map[$field['key'].'_m'] = $field;
                    }
                }
            }
        }

        return $map;
    }

    public static function isContainer(string $type): bool
    {
        return (bool) (self::widgets()[$type]['container'] ?? false);
    }

    /** Type dont l'enregistrement exige le rôle super-administrateur. */
    public static function isRestricted(string $type): bool
    {
        return (bool) (self::widgets()[$type]['restricted'] ?? false);
    }
}
