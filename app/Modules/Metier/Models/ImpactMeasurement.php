<?php

declare(strict_types=1);

namespace App\Modules\Metier\Models;

use Illuminate\Database\Eloquent\Model;

class ImpactMeasurement extends Model
{
    protected $table = 'impact_measurements';

    protected $fillable = ['indicator_id', 'measured_on', 'value', 'note'];

    protected function casts(): array
    {
        return ['measured_on' => 'date', 'value' => 'float'];
    }
}
