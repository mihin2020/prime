<?php

declare(strict_types=1);

namespace App\Modules\Metier\Models;

use App\Core\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;

class MysteryGrid extends Model
{
    use HasPublicUlid;

    protected $table = 'mystery_grids';

    protected $fillable = ['name', 'sector', 'sections', 'is_active'];

    protected function casts(): array
    {
        return ['sections' => 'array', 'is_active' => 'boolean'];
    }
}
