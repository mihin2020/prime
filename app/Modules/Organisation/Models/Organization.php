<?php

declare(strict_types=1);

namespace App\Modules\Organisation\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Compte organisation B2B (CDC §11.2). */
class Organization extends Model
{
    use HasPublicUlid;

    protected $fillable = ['owner_user_id', 'name', 'sector', 'city', 'phone', 'email'];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(Member::class, 'organization_id');
    }

    public function seats(): HasMany
    {
        return $this->hasMany(Seat::class, 'organization_id');
    }
}
