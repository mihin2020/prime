<?php

declare(strict_types=1);

namespace App\Modules\Certificats\Listeners;

use App\Core\Events\LearningCompleted;
use App\Core\Modules\ModuleRegistry;
use App\Models\User;
use App\Modules\Certificats\Enums\CertificateKind;
use App\Modules\Certificats\Models\CertificateTemplate;
use App\Modules\Certificats\Services\CertificateIssuer;

/**
 * Délivre le certificat ou l'attestation quand un parcours est achevé (CRT-04).
 * Idempotent : un second événement pour le même titulaire et le même parcours ne crée rien.
 */
class IssueCertificateOnLearningCompleted
{
    public function __construct(
        private readonly ModuleRegistry $modules,
        private readonly CertificateIssuer $issuer,
    ) {}

    public function handle(LearningCompleted $event): void
    {
        if (! $this->modules->enabled('certificats')) {
            return;
        }

        $user = User::query()->find($event->userId);
        if ($user === null) {
            return;
        }

        $this->issuer->issue($user, [
            'subject_type' => $event->subjectType,
            'subject_ulid' => $event->subjectUlid,
            'title' => $event->title,
            'kind' => CertificateKind::tryFrom($event->kind) ?? CertificateKind::Certificate,
            'instructor' => $event->instructorName,
            'hours' => $event->hours,
            'score' => $event->score,
            'template' => $event->templateUlid === null ? null
                : CertificateTemplate::query()->active()->where('ulid', $event->templateUlid)->first(),
        ]);
    }
}
