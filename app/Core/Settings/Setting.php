<?php

declare(strict_types=1);

namespace App\Core\Settings;

use Illuminate\Database\Eloquent\Model;

/**
 * Paramètre clé/valeur (CDC §13.4). Les secrets utilisent la colonne `is_secret`
 * et sont chiffrés ; ils ne sont jamais renvoyés en clair à l'interface.
 */
class Setting extends Model
{
    protected $fillable = ['group', 'key', 'value', 'is_secret'];

    protected function casts(): array
    {
        return [
            'value' => 'array',
            'is_secret' => 'boolean',
        ];
    }
}
