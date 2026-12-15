<?php

declare(strict_types=1);

namespace App\Modules\Cours\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Models\User;
use App\Modules\Cours\Enums\SubmissionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Remise d'un devoir par un apprenant (ASG-02 à ASG-04). Fichiers sur disque privé.
 *
 * @property int $id
 * @property string $ulid
 * @property int $assignment_id
 * @property int $user_id
 * @property ?string $content
 * @property ?array<int, array{path: string, name: string, size: int, mime: string}> $files
 * @property SubmissionStatus $status
 * @property int $attempt
 * @property bool $is_late
 * @property ?int $score
 * @property ?bool $passed
 * @property ?string $feedback
 * @property ?int $graded_by
 * @property Carbon $submitted_at
 * @property ?Carbon $graded_at
 * @property-read CourseAssignment $assignment
 * @property-read User $user
 */
class Submission extends Model
{
    use HasPublicUlid;

    protected $table = 'course_submissions';

    protected $fillable = ['assignment_id', 'user_id', 'content', 'submitted_at'];

    protected function casts(): array
    {
        return [
            'files' => 'array',
            'status' => SubmissionStatus::class,
            'attempt' => 'integer',
            'is_late' => 'boolean',
            'score' => 'integer',
            'passed' => 'boolean',
            'submitted_at' => 'datetime',
            'graded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<CourseAssignment, $this> */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(CourseAssignment::class, 'assignment_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
