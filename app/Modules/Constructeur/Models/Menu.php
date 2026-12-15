<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Models;

use Illuminate\Database\Eloquent\Model;

/** @property array<int, array<string, mixed>> $items */
class Menu extends Model
{
    public const LOCATIONS = ['main' => 'Menu principal', 'footer' => 'Pied de page'];

    protected $table = 'builder_menus';

    protected $fillable = ['location', 'items'];

    protected function casts(): array
    {
        return ['items' => 'array'];
    }
}
