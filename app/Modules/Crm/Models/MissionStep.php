<?php

declare(strict_types=1);

namespace App\Modules\Crm\Models;

use Illuminate\Database\Eloquent\Model;

/** Étape cochable d'une mission. */
class MissionStep extends Model
{
    protected $table = 'crm_mission_steps';

    protected $fillable = ['mission_id', 'position', 'title', 'due_on', 'done_at', 'notes'];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'done_at' => 'datetime'];
    }
}
