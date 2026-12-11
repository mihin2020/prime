<?php

declare(strict_types=1);

namespace App\Core\Concerns;

use Illuminate\Support\Str;

/**
 * Identifiant public ULID (CDC §18.1) : la clé primaire entière reste interne,
 * seule la colonne `ulid` apparaît dans les URL et l'API.
 */
trait HasPublicUlid
{
    public static function bootHasPublicUlid(): void
    {
        static::creating(function ($model): void {
            if (empty($model->ulid)) {
                $model->ulid = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }
}
