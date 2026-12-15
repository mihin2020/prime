<?php

declare(strict_types=1);

namespace App\Modules\Cours\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Models\User;
use App\Modules\Cours\Enums\EnrollmentSource;
use App\Modules\Cours\Enums\EnrollmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Inscription d'un apprenant à un cours (CDC §8.8).
 *
 * @property int $id
 * @property string $ulid
 * @property int $course_id
 * @property int $user_id
 * @property EnrollmentStatus $status
 * @property EnrollmentSource $source
 * @property ?int $order_item_id
 * @property ?string $bundle_ulid
 * @property Carbon $enrolled_at
 * @property ?Carbon $expires_at
 * @property ?Carbon $cancelled_at
 * @property ?int $last_lesson_id
 * @property int $progress_percent
 * @property ?Carbon $completed_at
 * @property-read Course $course
 * @property-read User $user
 */
class CourseEnrollment extends Model
{
    use HasPublicUlid;

    protected $fillable = [
        'course_id', 'user_id', 'status', 'source', 'order_item_id', 'bundle_ulid', 'enrolled_at',
        'expires_at', 'cancelled_at', 'last_lesson_id', 'progress_percent',
    ];

    protected function casts(): array
    {
        return [
            'status' => EnrollmentStatus::class,
            'source' => EnrollmentSource::class,
            'order_item_id' => 'integer',
            'enrolled_at' => 'datetime',
            'expires_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'completed_at' => 'datetime',
            'last_lesson_id' => 'integer',
            'progress_percent' => 'integer',
        ];
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<LessonProgress, $this> */
    public function progress(): HasMany
    {
        return $this->hasMany(LessonProgress::class, 'enrollment_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /** Active et non expirée (la condition de cohorte est vérifiée par CourseAccess). */
    public function isUsable(): bool
    {
        return $this->status === EnrollmentStatus::Active && ! $this->isExpired();
    }
}
