<?php

declare(strict_types=1);

namespace App\Modules\Cours\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Tentative de quiz : questions tirées (et ordre des réponses) figées au démarrage,
 * correction et chronométrage calculés côté serveur (CDC §9.1).
 *
 * @property int $id
 * @property string $ulid
 * @property int $quiz_id
 * @property int $user_id
 * @property array<int, array{id: int, order: list<string>}> $questions
 * @property ?array<string, mixed> $answers
 * @property ?int $score
 * @property ?int $max_score
 * @property ?int $percent
 * @property ?bool $passed
 * @property Carbon $started_at
 * @property ?Carbon $expires_at
 * @property ?Carbon $submitted_at
 * @property-read CourseQuiz $quiz
 */
class QuizAttempt extends Model
{
    use HasPublicUlid;

    protected $table = 'course_quiz_attempts';

    protected $fillable = ['quiz_id', 'user_id', 'questions', 'started_at', 'expires_at'];

    protected function casts(): array
    {
        return [
            'questions' => 'array',
            'answers' => 'array',
            'review' => 'array',
            'score' => 'integer',
            'max_score' => 'integer',
            'percent' => 'integer',
            'passed' => 'boolean',
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<CourseQuiz, $this> */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(CourseQuiz::class, 'quiz_id');
    }

    public function isOpen(): bool
    {
        return $this->submitted_at === null;
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
