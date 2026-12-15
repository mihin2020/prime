<?php

declare(strict_types=1);

namespace App\Modules\Cours\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Modules\Cours\Enums\ShowAnswers;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Stevebauman\Purify\Facades\Purify;

/**
 * Réglages d'une leçon de type Quiz (CDC §9.1). Les questions viennent de la banque du cours.
 *
 * @property int $id
 * @property string $ulid
 * @property int $course_id
 * @property int $lesson_id
 * @property ?string $instructions
 * @property int $pass_percent
 * @property ?int $max_attempts
 * @property ?int $time_limit_minutes
 * @property string $question_order defined|random|ascending|descending
 * @property string $layout single|full
 * @property bool $hide_previous
 * @property bool $hide_question_number
 * @property bool $shuffle_answers
 * @property ?int $draw_count
 * @property ShowAnswers $show_answers
 * @property-read CourseLesson $lesson
 */
class CourseQuiz extends Model
{
    use HasPublicUlid;

    protected $fillable = [
        'course_id', 'lesson_id', 'instructions', 'pass_percent', 'max_attempts', 'time_limit_minutes',
        'question_order', 'layout', 'hide_previous', 'hide_question_number', 'shuffle_answers', 'draw_count', 'show_answers',
    ];

    protected $attributes = ['pass_percent' => 80, 'question_order' => 'defined', 'layout' => 'single'];

    protected function casts(): array
    {
        return [
            'pass_percent' => 'integer',
            'max_attempts' => 'integer',
            'time_limit_minutes' => 'integer',
            'hide_previous' => 'boolean',
            'hide_question_number' => 'boolean',
            'shuffle_answers' => 'boolean',
            'draw_count' => 'integer',
            'show_answers' => ShowAnswers::class,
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

    /** @return BelongsToMany<CourseQuestion, $this> */
    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(CourseQuestion::class, 'course_quiz_question', 'quiz_id', 'question_id')
            ->withPivot('position')->orderByPivot('position');
    }

    /** @return HasMany<QuizAttempt, $this> */
    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class, 'quiz_id');
    }
}
