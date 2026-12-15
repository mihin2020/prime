<?php

declare(strict_types=1);

namespace App\Modules\Metier\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Models\User;
use App\Modules\Metier\Enums\ProgramKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CoachingProgram extends Model
{
    use HasPublicUlid;

    protected $table = 'coaching_programs';

    protected $fillable = ['kind', 'title', 'coach_user_id', 'coachee_user_id', 'coachee_name', 'organization_id', 'mission_id', 'objectives', 'planned_sessions', 'starts_on', 'status', 'summary', 'milestones'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'milestones' => 'array', 'kind' => ProgramKind::class];
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coach_user_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(CoachingSession::class, 'program_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(CoachingParticipant::class, 'program_id');
    }
}
