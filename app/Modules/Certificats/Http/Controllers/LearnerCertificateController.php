<?php

declare(strict_types=1);

namespace App\Modules\Certificats\Http\Controllers;

use App\Core\Settings\SettingsRepository;
use App\Http\Controllers\Controller;
use App\Modules\Certificats\Models\Certificate;
use App\Modules\Certificats\Services\CertificateRenderer;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

/** Espace apprenant : mes certificats, téléchargement contrôlé, partage LinkedIn (CRT-04, CRT-08). */
class LearnerCertificateController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $org = (string) app(SettingsRepository::class)->get('site_name', 'PRIME RISE ACADEMY');

        $certificates = Certificate::query()->ownedBy($request->user())->with('template')
            ->latest('issued_at')->get()
            ->map(fn (Certificate $c) => self::present($c) + [
                'download_url' => $c->isValid() ? route('apprenant.certificates.download', $c) : null,
                'linkedin_url' => $c->isValid() ? $c->linkedinUrl($org) : null,
                'heading' => $c->template?->heading ?? mb_strtoupper($c->kind->label()),
                'awarded_to' => $c->kind->awardedTo(),
                'signatory' => $c->template?->signatory_name,
                'primary_color' => $c->template?->primary_color ?? '#0A325D',
                'accent_color' => $c->template?->accent_color ?? '#C19537',
            ]);

        return Inertia::render('Apprenant/Certificats', ['certificates' => $certificates]);
    }

    public function download(Request $request, Certificate $certificate, CertificateRenderer $renderer): Response
    {
        // Jamais le certificat d'un autre utilisateur ; un certificat révoqué n'est plus téléchargeable.
        abort_unless($certificate->user_id === $request->user()->id, 404);
        abort_unless($certificate->isValid(), 403, 'Ce certificat a été révoqué.');

        return self::pdf($certificate, $renderer);
    }

    public static function pdf(Certificate $certificate, CertificateRenderer $renderer): Response
    {
        return response($renderer->contents($certificate), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$certificate->fileName().'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** @return array<string, mixed> */
    public static function present(Certificate $c): array
    {
        return [
            'ulid' => $c->ulid,
            'number' => $c->number,
            'code' => $c->formattedCode(),
            'title' => $c->title,
            'holder_name' => $c->holder_name,
            'kind' => $c->kind->value,
            'kind_label' => $c->kind->label(),
            'hours' => CertificateRenderer::hours($c->hours),
            'score' => $c->score !== null ? CertificateRenderer::score($c->score) : null,
            'issued_at' => $c->issued_at->toIso8601String(),
            'status' => $c->status->value,
            'status_label' => $c->status->label(),
            'status_tone' => $c->status->tone(),
            'verify_url' => $c->verificationUrl(),
        ];
    }
}
