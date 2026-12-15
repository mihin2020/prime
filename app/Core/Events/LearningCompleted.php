<?php

declare(strict_types=1);

namespace App\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Émis quand un apprenant remplit les conditions d'achèvement d'un parcours
 * (cours du module Cours, cohorte du module Programmes…). Le module
 * Certificats l'écoute pour délivrer le certificat ou l'attestation (CRT-01).
 * Il peut être émis plusieurs fois : l'écouteur doit être idempotent.
 */
class LearningCompleted
{
    use Dispatchable;

    public function __construct(
        public readonly int $userId,
        /** Type court stable : 'course', 'cohort'… */
        public readonly string $subjectType,
        public readonly string $subjectUlid,
        /** Intitulé imprimé sur le certificat. */
        public readonly string $title,
        /** Nom de la formatrice ou du formateur à faire figurer. */
        public readonly ?string $instructorName = null,
        /** Durée en heures, note finale en %, mention… */
        public readonly ?float $hours = null,
        public readonly ?float $score = null,
        /** 'certificate' (avec évaluation) ou 'attendance' (attestation de suivi). */
        public readonly string $kind = 'certificate',
        /** Modèle choisi pour ce parcours ; sinon le modèle par défaut de la nature. */
        public readonly ?string $templateUlid = null,
    ) {}
}
