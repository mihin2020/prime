<?php

declare(strict_types=1);

namespace App\Modules\Metier\Models;

use Illuminate\Database\Eloquent\Model;

class CharterVersion extends Model
{
    protected $table = 'charter_versions';

    protected $fillable = ['charter_id', 'version', 'blocks', 'note'];

    protected function casts(): array
    {
        return ['blocks' => 'array'];
    }
}
