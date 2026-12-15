<?php

declare(strict_types=1);

namespace App\Modules\Organisation\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Collaborateur d'une organisation (invité ou actif). */
class Member extends Model
{
    use HasPublicUlid;

    protected $table = 'organization_members';

    protected $attributes = ['role' => 'member', 'status' => 'invited'];

    protected $fillable = ['organization_id', 'user_id', 'name', 'email', 'phone', 'role', 'status', 'invited_at', 'joined_at'];

    protected function casts(): array
    {
        return ['invited_at' => 'datetime', 'joined_at' => 'datetime'];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
