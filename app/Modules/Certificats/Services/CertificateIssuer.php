<?php

declare(strict_types=1);

namespace App\Modules\Certificats\Services;

use App\Models\User;
use App\Modules\Certificats\Enums\CertificateKind;
use App\Modules\Certificats\Enums\CertificateStatus;
use App\Modules\Certificats\Models\Certificate;
use App\Modules\Certificats\Models\CertificateTemplate;
use App\Modules\Certificats\Notifications\CertificateIssuedNotification;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Délivrance, regénération et révocation des certificats (CRT-04 à CRT-06).
 * La délivrance est idempotente : un seul certificat par titulaire et par parcours (user + subject).
 */
class CertificateIssuer
{
    public function __construct(
        private readonly CertificateNumbering $numbering,
        private readonly CertificateRenderer $renderer,
    ) {}

    /**
     * @param  array{subject_type: string, subject_ulid: string, title: string, kind?: CertificateKind, instructor?: ?string, hours?: ?float, score?: ?float, template?: ?CertificateTemplate, issued_by?: ?int}  $data
     * @return array{certificate: Certificate, created: bool}
     */
    public function issue(User $user, array $data, bool $notify = true): array
    {
        $existing = $this->existing($user, $data['subject_type'], $data['subject_ulid']);
        if ($existing) {
            return ['certificate' => $existing, 'created' => false];
        }

        $kind = $data['kind'] ?? CertificateKind::Certificate;
        $template = $data['template'] ?? CertificateTemplate::defaultFor($kind);

        try {
            $certificate = DB::transaction(function () use ($user, $data, $kind, $template): Certificate {
                $numbering = $this->numbering->next((int) now()->format('Y'));

                return Certificate::query()->create([
                    'number' => $numbering['number'],
                    'year' => $numbering['year'],
                    'sequence' => $numbering['sequence'],
                    'verification_code' => Certificate::generateCode(),
                    'user_id' => $user->id,
                    'certificate_template_id' => $template?->id,
                    'subject_type' => $data['subject_type'],
                    'subject_ulid' => $data['subject_ulid'],
                    'title' => Str::limit(trim($data['title']), 250, ''),
                    'holder_name' => $user->name,
                    'instructor_name' => $data['instructor'] ?? null,
                    'hours' => $data['hours'] ?? null,
                    'score' => $data['score'] ?? null,
                    'kind' => $kind,
                    'compliance_note' => $template?->compliance_note,
                    'issued_at' => now(),
                    'issued_by' => $data['issued_by'] ?? null,
                ]);
            });
        } catch (QueryException $e) {
            // Course entre deux émissions simultanées : la contrainte unique a joué, on renvoie le premier.
            $existing = $this->existing($user, $data['subject_type'], $data['subject_ulid']);
            if ($existing) {
                return ['certificate' => $existing, 'created' => false];
            }
            throw $e;
        }

        // Le PDF est produit tout de suite ; en cas d'échec, il sera régénéré au premier téléchargement.
        try {
            $this->renderer->store($certificate);
        } catch (Throwable $e) {
            report($e);
        }

        activity('certificats')->performedOn($certificate)->causedBy($data['issued_by'] ?? null)
            ->withProperties(['number' => $certificate->number, 'subject' => $certificate->subject_type.':'.$certificate->subject_ulid])
            ->log('Certificat délivré');

        if ($notify) {
            $user->notify(new CertificateIssuedNotification($certificate));
        }

        return ['certificate' => $certificate, 'created' => true];
    }

    /** Délivrance manuelle par l'administration : intitulé libre, sans parcours associé. */
    public function issueManual(User $user, string $title, CertificateKind $kind, ?CertificateTemplate $template, User $by, ?float $hours = null, ?float $score = null, ?string $instructor = null): Certificate
    {
        return $this->issue($user, [
            'subject_type' => Certificate::SUBJECT_MANUAL,
            'subject_ulid' => (string) Str::ulid(),
            'title' => $title,
            'kind' => $kind,
            'template' => $template,
            'hours' => $hours,
            'score' => $score,
            'instructor' => $instructor,
            'issued_by' => $by->id,
        ])['certificate'];
    }

    public function regenerate(Certificate $certificate, ?User $by = null): void
    {
        $this->renderer->store($certificate);
        activity('certificats')->performedOn($certificate)->causedBy($by)
            ->withProperties(['number' => $certificate->number])->log('PDF du certificat régénéré');
    }

    /** Révocation avec motif journalisé (CRT-06). */
    public function revoke(Certificate $certificate, string $reason, User $by): void
    {
        DB::transaction(function () use ($certificate, $reason, $by): void {
            $certificate->forceFill([
                'status' => CertificateStatus::Revoked,
                'revoked_at' => now(),
                'revocation_reason' => $reason,
                'revoked_by' => $by->id,
            ])->save();
        });

        activity('certificats')->performedOn($certificate)->causedBy($by)
            ->withProperties(['number' => $certificate->number, 'reason' => $reason])->log('Certificat révoqué');

        // Le PDF porte désormais la mention « révoqué ».
        try {
            $this->renderer->store($certificate);
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function existing(User $user, string $subjectType, string $subjectUlid): ?Certificate
    {
        return Certificate::query()->where([
            'user_id' => $user->id,
            'subject_type' => $subjectType,
            'subject_ulid' => $subjectUlid,
        ])->first();
    }
}
