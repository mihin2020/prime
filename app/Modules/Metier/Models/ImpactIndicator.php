<?php

declare(strict_types=1);

namespace App\Modules\Metier\Models;

use App\Core\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImpactIndicator extends Model
{
    use HasPublicUlid;

    protected $table = 'impact_indicators';

    protected $fillable = ['name', 'unit', 'baseline', 'target', 'organization_id', 'mission_id'];

    protected function casts(): array
    {
        return ['baseline' => 'float', 'target' => 'float'];
    }

    public function measurements(): HasMany
    {
        return $this->hasMany(ImpactMeasurement::class, 'indicator_id');
    }
}
