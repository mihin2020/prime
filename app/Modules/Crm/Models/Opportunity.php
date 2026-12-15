<?php

declare(strict_types=1);

namespace App\Modules\Crm\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Models\User;
use App\Modules\Crm\Enums\OpportunityStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Opportunité commerciale du pipeline (CRM-03). */
class Opportunity extends Model
{
    use HasPublicUlid;

    protected $table = 'crm_opportunities';

    protected $attributes = ['status' => 'new', 'source' => 'site'];

    protected $fillable = [
        'organization_id', 'quote_request_id', 'title', 'status', 'source', 'owner_id', 'participants',
        'amount_estimate', 'formula_slug', 'description', 'notes', 'meeting_at', 'lost_reason', 'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OpportunityStatus::class,
            'participants' => 'integer',
            'amount_estimate' => 'integer',
            'meeting_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function interactions(): HasMany
    {
        return $this->hasMany(Interaction::class, 'opportunity_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'opportunity_id');
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class, 'opportunity_id');
    }
}
