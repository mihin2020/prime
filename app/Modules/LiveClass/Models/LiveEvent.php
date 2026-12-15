<?php

declare(strict_types=1);

namespace App\Modules\LiveClass\Models;

use Illuminate\Database\Eloquent\Model;

/** Événement reçu d'un prestataire (journal et idempotence). */
class LiveEvent extends Model
{
    protected $fillable = ['provider', 'event_key', 'type', 'meeting_id', 'status', 'error', 'processed_at'];

    protected function casts(): array
    {
        return ['processed_at' => 'datetime'];
    }
}
