<?php

declare(strict_types=1);

namespace App\Modules\Metier\Models;

use Illuminate\Database\Eloquent\Model;

class CharterAcknowledgement extends Model
{
    protected $table = 'charter_acknowledgements';

    protected $fillable = ['distribution_id', 'name', 'email', 'acknowledged_at', 'ip'];

    protected function casts(): array
    {
        return ['acknowledged_at' => 'datetime'];
    }
}
