<?php

declare(strict_types=1);

namespace App\Modules\Abonnements\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Models\User;
use App\Modules\Abonnements\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Abonnement d'un utilisateur à une formule.
 *
 * @property int $id
 * @property string $ulid
 * @property int $user_id
 * @property int $plan_id
 * @property SubscriptionStatus $status
 * @property Carbon $started_at
 * @property ?Carbon $trial_ends_at
 * @property Carbon $current_period_start
 * @property Carbon $current_period_end
 * @property bool $auto_renew
 * @property ?Carbon $cancelled_at
 * @property ?Carbon $ended_at
 * @property ?Carbon $reminder_sent_at
 * @property-read Plan $plan
 * @property-read User $user
 */
class Subscription extends Model
{
    use HasPublicUlid;

    /** Délai de grâce après la fin de période pour régler un renouvellement. */
    public const GRACE_DAYS = 3;

    protected $fillable = [
        'user_id', 'plan_id', 'status', 'started_at', 'trial_ends_at', 'current_period_start', 'current_period_end',
        'auto_renew', 'cancelled_at', 'ended_at', 'reminder_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'started_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'current_period_start' => 'datetime',
            'current_period_end' => 'datetime',
            'cancelled_at' => 'datetime',
            'ended_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'auto_renew' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    /** @return HasMany<SubscriptionPayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    /** Date limite d'accès : fin de période, plus la grâce sauf annulation volontaire. */
    public function accessUntil(): Carbon
    {
        return $this->status === SubscriptionStatus::Cancelled
            ? $this->current_period_end
            : $this->current_period_end->copy()->addDays(self::GRACE_DAYS);
    }

    public function grantsAccess(?Carbon $now = null): bool
    {
        $now ??= now();
        if ($this->ended_at !== null || $this->status === SubscriptionStatus::Expired) {
            return false;
        }

        return $now->lessThanOrEqualTo($this->accessUntil());
    }
}
