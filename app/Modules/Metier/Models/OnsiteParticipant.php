<?php

declare(strict_types=1);

namespace App\Modules\Metier\Models;

use App\Core\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OnsiteParticipant extends Model
{
    use HasPublicUlid;

    protected $table = 'onsite_participants';

    protected $fillable = ['session_id', 'name', 'email', 'signed_at'];

    protected function casts(): array
    {
        return ['signed_at' => 'datetime'];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(OnsiteSession::class, 'session_id');
    }
}
