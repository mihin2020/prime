<?php

declare(strict_types=1);

namespace App\Modules\Site\Models;

use App\Core\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;

/**
 * Chiffre clé affiché en compteur animé (ex. « 17 » + « ans » + « d’expérience »).
 * Un chiffre sans valeur n'est jamais affiché publiquement.
 */
class KeyFigure extends Model
{
    use HasPublicUlid;

    protected $table = 'site_key_figures';

    protected $attributes = ['position' => 0, 'is_published' => true];

    protected $fillable = ['value', 'suffix', 'label', 'position', 'is_published'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }
}
