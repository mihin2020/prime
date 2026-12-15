<?php

declare(strict_types=1);

namespace App\Modules\Cours\Models;

use App\Core\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Chapitre ordonné d'un cours (LMS-CUR-01).
 *
 * @property int $id
 * @property string $ulid
 * @property int $course_id
 * @property string $title
 * @property ?string $summary
 * @property int $position
 * @property-read Course $course
 */
class CourseChapter extends Model
{
    use HasPublicUlid;

    protected $fillable = ['course_id', 'title', 'summary', 'position'];

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return HasMany<CourseLesson, $this> */
    public function lessons(): HasMany
    {
        return $this->hasMany(CourseLesson::class, 'chapter_id')->orderBy('position')->orderBy('id');
    }
}
