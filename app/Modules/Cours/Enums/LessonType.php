<?php

declare(strict_types=1);

namespace App\Modules\Cours\Enums;

/** Types de leçon (CDC §8.3, LMS-CUR-03). */
enum LessonType: string
{
    case Video = 'video';
    case Text = 'text';
    case Document = 'document';
    case Link = 'link';
    case Quiz = 'quiz';
    case Assignment = 'assignment';
    case Live = 'live';

    public function label(): string
    {
        return match ($this) {
            self::Video => 'Vidéo',
            self::Text => 'Lecture',
            self::Document => 'Document',
            self::Link => 'Lien externe',
            self::Quiz => 'Quiz',
            self::Assignment => 'Devoir',
            self::Live => 'Classe en direct',
        };
    }

    /** L'achèvement est automatique (quiz réussi, devoir validé) : pas de bouton « Marquer comme terminée ». */
    public function completesAutomatically(): bool
    {
        return $this === self::Quiz || $this === self::Assignment;
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
