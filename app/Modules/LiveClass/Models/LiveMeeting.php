<?php

declare(strict_types=1);

namespace App\Modules\LiveClass\Models;

use App\Modules\Cours\Models\CourseLesson;
use App\Modules\Programmes\Models\CohortSession;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property ?int $cohort_session_id
 * @property ?int $course_lesson_id
 * @property string $provider
 * @property string $meeting_id
 * @property ?string $passcode
 * @property ?Carbon $ended_at
 * @property ?Carbon $attendance_processed_at
 * @property ?string $recording_url
 * @property ?Carbon $recording_synced_at
 * @property-read ?CohortSession $session
 * @property-read ?CourseLesson $lesson
 */
class LiveMeeting extends Model
{
    protected $fillable = ['cohort_session_id', 'course_lesson_id', 'provider', 'meeting_id', 'passcode', 'ended_at', 'attendance_processed_at', 'recording_url', 'recording_synced_at'];

    protected function casts(): array
    {
        return ['ended_at' => 'datetime', 'attendance_processed_at' => 'datetime', 'recording_synced_at' => 'datetime'];
    }

    /** @return BelongsTo<CourseLesson, $this> */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(CourseLesson::class, 'course_lesson_id');
    }

    /** @return BelongsTo<CohortSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(CohortSession::class, 'cohort_session_id');
    }
}
