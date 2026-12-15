<?php

declare(strict_types=1);

namespace App\Modules\Cours\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Leçon terminée par un inscrit (PRG-01).
 *
 * @property int $id
 * @property int $enrollment_id
 * @property int $lesson_id
 * @property Carbon $completed_at
 */
class LessonProgress extends Model
{
    protected $table = 'course_lesson_progress';

    protected $fillable = ['enrollment_id', 'lesson_id', 'completed_at'];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }
}
