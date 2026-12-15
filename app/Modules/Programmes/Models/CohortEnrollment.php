<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Models\User;
use App\Modules\Programmes\Enums\EnrollmentSource;
use App\Modules\Programmes\Enums\EnrollmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Inscription d'un apprenant à une cohorte.
 *
 * @property int $id
 * @property string $ulid
 * @property int $cohort_id
 * @property int $user_id
 * @property EnrollmentStatus $status
 * @property EnrollmentSource $source
 * @property ?int $order_item_id
 * @property ?Carbon $enrolled_at
 * @property ?Carbon $cancelled_at
 * @property ?int $final_score
 * @property ?bool $final_passed
 * @property-read Cohort $cohort
 * @property-read User $user
 */
class CohortEnrollment extends Model
{
    use HasPublicUlid;

    protected $fillable = ['cohort_id', 'user_id', 'status', 'source', 'order_item_id', 'enrolled_at', 'cancelled_at', 'final_score', 'final_passed'];

    /** Une cohorte à la corbeille masque ses inscriptions partout ; sa restauration les fait réapparaître. */
    protected static function booted(): void
    {
        static::addGlobalScope('cohort_not_trashed', fn (Builder $q) => $q->whereHas('cohort'));
    }

    protected function casts(): array
    {
        return [
            'status' => EnrollmentStatus::class,
            'source' => EnrollmentSource::class,
            'enrolled_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'order_item_id' => 'integer',
            'final_score' => 'integer',
            'final_passed' => 'boolean',
        ];
    }

    /** @return BelongsTo<Cohort, $this> */
    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return $this->status === EnrollmentStatus::Active;
    }
}
