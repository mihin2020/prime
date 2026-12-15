<?php

declare(strict_types=1);

namespace App\Modules\Organisation\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Place achetée par une organisation pour une cohorte ou un cours. */
class Seat extends Model
{
    use HasPublicUlid;

    protected $table = 'organization_seats';

    protected $attributes = ['status' => 'available', 'position' => 1];

    protected $fillable = ['organization_id', 'type', 'subject_ulid', 'order_item_id', 'position', 'user_id', 'status', 'assigned_at'];

    protected function casts(): array
    {
        return ['assigned_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
