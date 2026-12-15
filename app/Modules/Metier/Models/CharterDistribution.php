<?php

declare(strict_types=1);

namespace App\Modules\Metier\Models;

use App\Core\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CharterDistribution extends Model
{
    use HasPublicUlid;

    protected $table = 'charter_distributions';

    protected $fillable = ['charter_id', 'version', 'organization_name', 'organization_id', 'mission_id'];

    protected function casts(): array
    {
        return [];
    }

    public function charter(): BelongsTo
    {
        return $this->belongsTo(Charter::class, 'charter_id');
    }

    public function acknowledgements(): HasMany
    {
        return $this->hasMany(CharterAcknowledgement::class, 'distribution_id');
    }
}
