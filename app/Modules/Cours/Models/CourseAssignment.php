<?php

declare(strict_types=1);

namespace App\Modules\Cours\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Modules\Cours\Enums\GradingMode;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Stevebauman\Purify\Facades\Purify;

/**
 * Réglages d'une leçon de type Devoir (CDC §9.2).
 *
 * @property int $id
 * @property string $ulid
 * @property int $course_id
 * @property int $lesson_id
 * @property ?string $instructions
 * @property ?array<int, array{path: string, name: string, size: int, mime: string}> $attachments
 * @property ?Carbon $due_at
 * @property GradingMode $grading
 * @property int $pass_score
 * @property bool $allow_text
 * @property int $max_files
 * @property-read CourseLesson $lesson
 * @property-read Course $course
 */
class CourseAssignment extends Model
{
    use HasPublicUlid;

    protected $fillable = ['course_id', 'lesson_id', 'instructions', 'due_at', 'grading', 'pass_score', 'allow_text', 'max_files'];

    protected function casts(): array
    {
        return [
            'attachments' => 'array',
            'due_at' => 'datetime',
            'grading' => GradingMode::class,
            'pass_score' => 'integer',
            'allow_text' => 'boolean',
            'max_files' => 'integer',
        ];
    }

    protected function instructions(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => $value === null || trim($value) === '' ? null : Purify::clean($value));
    }

    /** @return BelongsTo<CourseLesson, $this> */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(CourseLesson::class, 'lesson_id');
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return HasMany<Submission, $this> */
    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class, 'assignment_id');
    }
}
