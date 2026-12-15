<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Models;

use Illuminate\Database\Eloquent\Model;

class Redirect extends Model
{
    protected $table = 'builder_redirects';

    protected $fillable = ['from_path', 'to_path', 'status_code', 'hits'];

    /** Chemin canonique : barre initiale, sans barre finale, sans paramètres. */
    public static function normalize(string $path): string
    {
        $path = strtok(trim($path), '?#') ?: '/';
        $path = '/'.ltrim($path, '/');

        return $path === '/' ? '/' : rtrim($path, '/');
    }

    /** Vrai si l'ajout de from → to crée une boucle (directe ou via d'autres redirections). */
    public static function wouldLoop(string $from, string $to, ?int $ignoreId = null): bool
    {
        $current = self::normalize($to);
        for ($i = 0; $i < 15; $i++) {
            if ($current === $from) {
                return true;
            }
            $next = self::query()->where('from_path', $current)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->value('to_path');
            if ($next === null || ! str_starts_with((string) $next, '/')) {
                return false;
            }
            $current = self::normalize((string) $next);
        }

        return true;
    }
}
