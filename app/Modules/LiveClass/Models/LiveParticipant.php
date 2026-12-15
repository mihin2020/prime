<?php

declare(strict_types=1);

namespace App\Modules\LiveClass\Models;

use App\Models\User;
use App\Modules\Programmes\Models\CohortSession;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $cohort_session_id
 * @property string $identity
 * @property ?string $name
 * @property ?string $email
 * @property int $minutes
 * @property ?Carbon $first_join_at
 * @property ?Carbon $last_leave_at
 * @property ?int $matched_user_id
 * @property string $status
 * @property-read CohortSession $session
 */
class LiveParticipant extends Model
{
    public const MATCHED = 'matched';

    public const PENDING = 'pending';

    public const IGNORED = 'ignored';

    protected $fillable = ['cohort_session_id', 'identity', 'name', 'email', 'minutes', 'first_join_at', 'last_leave_at', 'matched_user_id', 'status'];

    protected function casts(): array
    {
        return ['minutes' => 'integer', 'first_join_at' => 'datetime', 'last_leave_at' => 'datetime'];
    }

    /** @return BelongsTo<CohortSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(CohortSession::class, 'cohort_session_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'matched_user_id');
    }
}
