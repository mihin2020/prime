<?php

declare(strict_types=1);

namespace App\Modules\Site\Enums;

/**
 * Les cinq modèles d'accueil (CDC §6, HOME-01/02). La valeur est stockée
 * dans le paramètre `active_home`.
 */
enum HomeVariant: string
{
    case Institutionnel = 'institutionnel';
    case Elearning = 'elearning';
    case Digital = 'digital';
    case Academie = 'academie';
    case Chaleureux = 'chaleureux';

    public function label(): string
    {
        return match ($this) {
            self::Institutionnel => 'Institutionnel',
            self::Elearning => 'E-learning',
            self::Digital => 'Digital',
            self::Academie => 'Académie',
            self::Chaleureux => 'Chaleureux',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Institutionnel => 'Présente le cabinet, ses domaines et ses programmes ; convertit vers l’inscription et le devis. Modèle recommandé.',
            self::Elearning => 'Centré sur les formations en ligne et le parcours de l’apprenant.',
            self::Digital => 'Style sombre et technologique : plateforme, indicateurs d’impact, formules.',
            self::Academie => 'Style d’institut : programmes phares, agenda et crédibilité académique.',
            self::Chaleureux => 'Ton humain et accessible : relations humaines, cohésion et team building.',
        };
    }

    /** Composant Inertia de la page. */
    public function component(): string
    {
        return 'Public/Home/'.ucfirst($this->value);
    }

    public static function fromSetting(mixed $value): self
    {
        return self::tryFrom(is_string($value) ? $value : '') ?? self::Institutionnel;
    }
}
