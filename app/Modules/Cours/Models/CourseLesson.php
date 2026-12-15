<?php

declare(strict_types=1);

namespace App\Modules\Cours\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Modules\Cours\Enums\LessonType;
use App\Modules\Cours\Enums\VideoSource;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Stevebauman\Purify\Facades\Purify;

/**
 * Leçon d'un chapitre (CDC §8.3). Les fichiers (MP4, PDF, documents) sont sur le
 * disque privé « local » et servis uniquement après contrôle d'accès.
 *
 * @property int $id
 * @property string $ulid
 * @property int $course_id
 * @property int $chapter_id
 * @property string $title
 * @property LessonType $type
 * @property ?string $summary
 * @property ?string $content
 * @property ?VideoSource $video_source
 * @property ?string $video_url
 * @property ?string $file_path
 * @property ?string $file_name
 * @property ?string $file_mime
 * @property ?int $file_size
 * @property ?string $external_url
 * @property ?Carbon $live_starts_at
 * @property ?string $live_recording_url
 * @property ?int $duration_minutes
 * @property bool $is_preview
 * @property bool $is_required
 * @property ?int $drip_days
 * @property ?Carbon $available_on
 * @property ?array<int, array{path: string, name: string, size: int, mime: string}> $attachments
 * @property int $position
 * @property-read Course $course
 * @property-read CourseChapter $chapter
 * @property-read ?CourseQuiz $quiz
 * @property-read ?CourseAssignment $assignment
 */
class CourseLesson extends Model
{
    use HasPublicUlid;

    protected $fillable = [
        'course_id', 'chapter_id', 'title', 'type', 'summary', 'content', 'video_source', 'video_url',
        'external_url', 'live_starts_at', 'live_recording_url', 'duration_minutes', 'is_preview', 'is_required', 'drip_days', 'available_on', 'position',
    ];

    protected function casts(): array
    {
        return [
            'type' => LessonType::class,
            'video_source' => VideoSource::class,
            'live_starts_at' => 'datetime',
            'duration_minutes' => 'integer',
            'file_size' => 'integer',
            'is_preview' => 'boolean',
            'is_required' => 'boolean',
            'drip_days' => 'integer',
            'available_on' => 'datetime',
            'attachments' => 'array',
            'position' => 'integer',
        ];
    }

    protected function content(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => $value === null || trim($value) === '' ? null : Purify::clean($value));
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return BelongsTo<CourseChapter, $this> */
    public function chapter(): BelongsTo
    {
        return $this->belongsTo(CourseChapter::class, 'chapter_id');
    }

    /** @return HasOne<CourseQuiz, $this> */
    public function quiz(): HasOne
    {
        return $this->hasOne(CourseQuiz::class, 'lesson_id');
    }

    /** @return HasOne<CourseAssignment, $this> */
    public function assignment(): HasOne
    {
        return $this->hasOne(CourseAssignment::class, 'lesson_id');
    }

    /** Le lien d'une séance en direct s'ouvre 15 minutes avant le début (comme les cohortes). */
    public const LIVE_OPENS_MINUTES_BEFORE = 15;

    public const LIVE_DEFAULT_MINUTES = 60;

    /** Fin de la séance en direct : début + durée (1 h par défaut). */
    public function liveEndsAt(): ?Carbon
    {
        return $this->live_starts_at?->copy()->addMinutes($this->duration_minutes ?: self::LIVE_DEFAULT_MINUTES);
    }

    /** « upcoming » (avant l'ouverture du lien), « open » (en cours) ou « ended ». */
    public function liveState(?Carbon $now = null): ?string
    {
        if ($this->type !== LessonType::Live || $this->live_starts_at === null) {
            return null;
        }
        $now ??= now();
        if ($now->lessThan($this->live_starts_at->copy()->subMinutes(self::LIVE_OPENS_MINUTES_BEFORE))) {
            return 'upcoming';
        }

        return $now->lessThanOrEqualTo($this->liveEndsAt()) ? 'open' : 'ended';
    }
}
