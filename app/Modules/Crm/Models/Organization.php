<?php

declare(strict_types=1);

namespace App\Modules\Crm\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Organisation cliente ou prospect (CRM-04). */
class Organization extends Model
{
    use HasPublicUlid;

    protected $table = 'crm_organizations';

    protected $fillable = ['user_id', 'name', 'type', 'sector', 'city', 'phone', 'email', 'notes'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class, 'organization_id');
    }

    public function opportunities(): HasMany
    {
        return $this->hasMany(Opportunity::class, 'organization_id');
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class, 'organization_id');
    }

    public function missions(): HasMany
    {
        return $this->hasMany(Mission::class, 'organization_id');
    }
}
