<?php

declare(strict_types=1);

namespace App\Core\Modules;

use Illuminate\Database\Eloquent\Model;

/**
 * État d'activation d'un module (CDC §14). Le manifeste module.json reste la source
 * du nom, de la version et des dépendances ; la base ne garde que l'état.
 *
 * @property string $slug
 * @property bool $enabled
 */
class Module extends Model
{
    protected $fillable = ['slug', 'enabled', 'version', 'enabled_at'];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'enabled_at' => 'datetime',
        ];
    }
}
