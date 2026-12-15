<?php

declare(strict_types=1);

namespace App\Modules\Cours\Enums;

/** Types de question (CDC §9.1) : formes classiques et formes interactives. */
enum QuestionType: string
{
    case TrueFalse = 'true_false';
    case Single = 'single';
    case Multiple = 'multiple';
    case Short = 'short';
    case Essay = 'essay';
    case FillBlank = 'fill_blank';
    case Matching = 'matching';
    case ImageAnswer = 'image_answer';
    case Ordering = 'ordering';
    case ImageMarking = 'image_marking';
    case Range = 'range';
    case Pin = 'pin';
    case Graph = 'graph';
    case Puzzle = 'puzzle';

    public function label(): string
    {
        return match ($this) {
            self::TrueFalse => 'Vrai / Faux',
            self::Single => 'Choix unique',
            self::Multiple => 'Choix multiple',
            self::Short => 'Réponse courte',
            self::Essay => 'Réponse rédigée',
            self::FillBlank => 'Texte à trous',
            self::Matching => 'Correspondance',
            self::ImageAnswer => 'Réponse en image',
            self::Ordering => 'Mise en ordre',
            self::ImageMarking => 'Marquage sur image',
            self::Range => 'Curseur (intervalle)',
            self::Pin => 'Épingle sur image',
            self::Graph => 'Graphique',
            self::Puzzle => 'Puzzle',
        };
    }

    public function group(): string
    {
        return in_array($this, [self::TrueFalse, self::Single, self::Multiple, self::Short, self::Essay, self::FillBlank], true) ? 'Classique' : 'Interactif';
    }

    /** Saisie par la liste de réponses (les autres types ont leurs propres champs). */
    public function isBasic(): bool
    {
        return in_array($this, [self::TrueFalse, self::Single, self::Multiple, self::Short], true);
    }

    /** Notée par le formateur. */
    public function isManual(): bool
    {
        return $this === self::Essay;
    }

    /** @return list<array{value: string, label: string, group: string}> */
    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label(), 'group' => $s->group()], self::cases());
    }
}
