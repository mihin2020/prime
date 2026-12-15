<?php

declare(strict_types=1);

namespace App\Modules\Certificats\Services;

use App\Modules\Certificats\Enums\CertificateKind;
use App\Modules\Certificats\Enums\TemplateDesign;
use App\Modules\Certificats\Enums\TemplateOrientation;
use App\Modules\Certificats\Models\CertificateTemplate;

/** Valeurs par défaut des modèles aux couleurs PRIME RISE (navy #0A325D, or #C19537). */
final class TemplateDefaults
{
    /** @return array<string, mixed> */
    public static function attributes(CertificateKind $kind): array
    {
        return match ($kind) {
            CertificateKind::Certificate => [
                'name' => 'Certificat de réussite',
                'kind' => CertificateKind::Certificate,
                'orientation' => TemplateOrientation::Landscape,
                'design' => TemplateDesign::Classique,
                'primary_color' => '#0A325D',
                'accent_color' => '#C19537',
                'heading' => 'CERTIFICAT DE RÉUSSITE',
                'body' => 'pour avoir suivi avec succès la formation {{formation}}',
                'signatory_name' => 'Aissata Aisha BELEM ép. SOULAMA',
                'signatory_title' => 'Fondatrice',
            ],
            CertificateKind::Attendance => [
                'name' => 'Attestation de suivi',
                'kind' => CertificateKind::Attendance,
                'orientation' => TemplateOrientation::Landscape,
                'design' => TemplateDesign::Moderne,
                'primary_color' => '#0A325D',
                'accent_color' => '#C19537',
                'heading' => 'ATTESTATION DE SUIVI',
                'body' => 'pour avoir suivi la formation {{formation}}, d’une durée de {{heures}}',
                'signatory_name' => 'Aissata Aisha BELEM ép. SOULAMA',
                'signatory_title' => 'Fondatrice',
            ],
        };
    }

    /**
     * Les cinq modèles fournis (certificats et attestations).
     *
     * @return list<array<string, mixed>>
     */
    public static function library(): array
    {
        $certificate = self::attributes(CertificateKind::Certificate);
        $attendance = self::attributes(CertificateKind::Attendance);

        return [
            [...$certificate, 'design' => TemplateDesign::Classique],
            [...$certificate, 'name' => 'Certificat prestige', 'design' => TemplateDesign::Prestige],
            [...$certificate, 'name' => 'Certificat institutionnel', 'design' => TemplateDesign::Institutionnel],
            [...$attendance, 'design' => TemplateDesign::Moderne],
            [...$attendance, 'name' => 'Attestation de présence', 'design' => TemplateDesign::Epure,
                'heading' => 'ATTESTATION DE PRÉSENCE', 'body' => 'pour sa participation à la session {{formation}}, tenue le {{date}}'],
        ];
    }

    /** Modèle non enregistré utilisé si aucun modèle actif n'existe pour cette nature. */
    public static function fallback(CertificateKind $kind): CertificateTemplate
    {
        $template = new CertificateTemplate;
        $template->forceFill([...self::attributes($kind), 'compliance_note' => null, 'signature_path' => null, 'is_active' => true, 'is_default' => true]);

        return $template;
    }
}
