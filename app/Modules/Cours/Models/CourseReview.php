<?php

declare(strict_types=1);

namespace App\Modules\Cours\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Models\User;
use App\Modules\Cours\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Avis d'un inscrit sur un cours (LMS-REV-01, LMS-REV-02).
 *
 * @property int $id
 * @property string $ulid
 * @property int $course_id
 * @property int $user_id
 * @property int $rating
 * @property ?string $comment
 * @property ReviewStatus $status
 * @property-read User $user
 * @property-read Course $course
 */
class CourseReview extends Model
{
    use HasPublicUlid;

    protected $fillable = ['course_id', 'user_id', 'rating', 'comment'];

    protected function casts(): array
    {
        return ['rating' => 'integer', 'status' => ReviewStatus::class];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
