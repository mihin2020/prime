<?php

declare(strict_types=1);

namespace App\Modules\Offres\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Génère un slug unique (corbeille comprise) pour un modèle du module. */
final class Slugger
{
    /**
     * @param  class-string<Model>  $class
     */
    public static function unique(string $class, string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'element';
        $slug = $base;
        $i = 2;
        while ($class::query()->withoutGlobalScopes()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
