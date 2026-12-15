<?php

declare(strict_types=1);

namespace App\Modules\Crm\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Models\User;
use App\Modules\Crm\Enums\MissionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Mission d'accompagnement en 5 étapes (MIS-01, MIS-02). */
class Mission extends Model
{
    use HasPublicUlid;

    /** Démarche d'accompagnement (CDC §2.3). */
    public const STEPS = ['Écoute', 'Diagnostic', 'Plan d’action', 'Accompagnement', 'Mesure'];

    protected $table = 'crm_missions';

    protected $attributes = ['status' => 'planned'];

    protected $fillable = ['organization_id', 'quote_id', 'title', 'status', 'manager_id', 'starts_on', 'ends_on'];

    protected function casts(): array
    {
        return ['status' => MissionStatus::class, 'starts_on' => 'date', 'ends_on' => 'date'];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class, 'quote_id');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function steps(): HasMany
    {
        return $this->hasMany(MissionStep::class, 'mission_id')->orderBy('position');
    }

    public function deliverables(): HasMany
    {
        return $this->hasMany(Deliverable::class, 'mission_id')->latest();
    }

    public function logs(): HasMany
    {
        return $this->hasMany(MissionLog::class, 'mission_id')->latest();
    }
}
