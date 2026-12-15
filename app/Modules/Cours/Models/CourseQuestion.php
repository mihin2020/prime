<?php

declare(strict_types=1);

namespace App\Modules\Cours\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Modules\Cours\Enums\QuestionType;
use Illuminate\Database\Eloquent\Model;

/**
 * Question de la banque d'un cours (QZ-01). La colonne `correct` est masquée de toute
 * sérialisation : elle n'est lue que par le correcteur côté serveur (QZ-02).
 *
 * @property int $id
 * @property string $ulid
 * @property int $course_id
 * @property QuestionType $type
 * @property string $prompt
 * @property int $points
 * @property ?array<int, array{key: string, text: string}> $options
 * @property array<int, string> $correct
 * @property ?string $explanation
 */
class CourseQuestion extends Model
{
    use HasPublicUlid;

    protected $fillable = ['course_id', 'type', 'prompt', 'points', 'options', 'correct', 'explanation'];

    protected $hidden = ['correct'];

    protected function casts(): array
    {
        return [
            'type' => QuestionType::class,
            'points' => 'integer',
            'options' => 'array',
            'correct' => 'array',
        ];
    }
}
