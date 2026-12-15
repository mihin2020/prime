<?php

declare(strict_types=1);

namespace App\Modules\Cours\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Note personnelle d'un apprenant sur une leçon (LMS-PLY-03).
 *
 * @property int $id
 * @property int $user_id
 * @property int $lesson_id
 * @property string $body
 */
class LessonNote extends Model
{
    protected $table = 'course_lesson_notes';

    protected $fillable = ['user_id', 'lesson_id', 'body'];
}
