<?php

declare(strict_types=1);

namespace App\Modules\Metier\Models;

use App\Core\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoachingSession extends Model
{
    use HasPublicUlid;

    protected $table = 'coaching_sessions';

    protected $fillable = ['program_id', 'held_on', 'duration_min', 'shared_summary', 'coach_notes', 'coachee_notes', 'action_plan'];

    protected function casts(): array
    {
        return ['held_on' => 'date', 'action_plan' => 'array'];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(CoachingProgram::class, 'program_id');
    }
}
