<?php

declare(strict_types=1);

namespace App\Modules\Metier\Models;

use App\Core\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Charter extends Model
{
    use HasPublicUlid;

    protected $table = 'charters';

    protected $fillable = ['title', 'sector', 'version', 'blocks'];

    protected function casts(): array
    {
        return ['blocks' => 'array'];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(CharterVersion::class, 'charter_id');
    }

    public function distributions(): HasMany
    {
        return $this->hasMany(CharterDistribution::class, 'charter_id');
    }
}
