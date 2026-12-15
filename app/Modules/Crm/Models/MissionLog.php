<?php

declare(strict_types=1);

namespace App\Modules\Crm\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Entrée du journal de bord d'une mission. */
class MissionLog extends Model
{
    protected $table = 'crm_mission_logs';

    protected $fillable = ['mission_id', 'user_id', 'body'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
