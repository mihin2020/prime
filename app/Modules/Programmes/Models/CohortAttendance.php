<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Présence d'un inscrit à une séance (COH-08, LIVE-07) : relevé automatique ou saisie manuelle.
 *
 * @property int $cohort_session_id
 * @property int $user_id
 * @property ?int $minutes
 * @property bool $present
 * @property bool $manual
 */
class CohortAttendance extends Model
{
    protected $fillable = ['cohort_session_id', 'user_id', 'minutes', 'present', 'manual', 'recorded_by'];

    protected function casts(): array
    {
        return [
            'minutes' => 'integer',
            'present' => 'boolean',
            'manual' => 'boolean',
        ];
    }

    /** @return BelongsTo<CohortSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(CohortSession::class, 'cohort_session_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
