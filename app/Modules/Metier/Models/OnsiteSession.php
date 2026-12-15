<?php

declare(strict_types=1);

namespace App\Modules\Metier\Models;

use App\Core\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OnsiteSession extends Model
{
    use HasPublicUlid;

    protected $table = 'onsite_sessions';

    protected $fillable = ['title', 'kind', 'location', 'starts_at', 'ends_at', 'capacity', 'facilitator', 'agenda', 'organization_id', 'mission_id'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function participants(): HasMany
    {
        return $this->hasMany(OnsiteParticipant::class, 'session_id');
    }
}
