<?php

declare(strict_types=1);

namespace App\Modules\Certificats\Http\Controllers;

use App\Core\Settings\SettingsRepository;
use App\Http\Controllers\Controller;
use App\Modules\Certificats\Models\Certificate;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Page publique /verifier-certificat (CRT-05, §5.1, §20.12) : n'expose que le nom,
 * l'intitulé, la date, le numéro et le statut. Recherche uniquement par code aléatoire
 * (le numéro séquentiel seul ne suffit pas), débit limité : pas d'énumération possible.
 */
class VerificationController extends Controller
{
    public function form(Request $request): Response
    {
        $input = $request->query('code');
        if (is_string($input) && $input !== '') {
            $code = Certificate::normalizeCode($input);
            if ($code !== null) {
                return redirect()->route('certificates.verify', ['code' => $code]);
            }

            return $this->page('form', null, $input, 'Saisissez le code de vérification de 10 caractères imprimé sous le QR code du certificat.')
                ->toResponse($request)->setStatusCode(422);
        }

        return $this->page('form')->toResponse($request);
    }

    public function show(Request $request, string $code): Response
    {
        $normalized = Certificate::normalizeCode($code);
        $certificate = $normalized ? Certificate::query()->where('verification_code', $normalized)->first() : null;

        if ($certificate === null) {
            return $this->page('not_found', null, $code)->toResponse($request)->setStatusCode(404);
        }

        return $this->page($certificate->isValid() ? 'valid' : 'revoked', $certificate, $certificate->formattedCode())->toResponse($request);
    }

    private function page(string $state, ?Certificate $c = null, ?string $code = null, ?string $error = null): \Inertia\Response
    {
        $site = (string) app(SettingsRepository::class)->get('site_name', 'PRIME RISE ACADEMY');
        $data = $c ? [
            'holder_name' => $c->holder_name,
            'title' => $c->title,
            'kind_label' => $c->kind->label(),
            'issued_at' => $c->issued_at->toIso8601String(),
            'number' => $c->number,
            'status' => $c->status->value,
            'status_label' => $c->status->label(),
            'revoked_at' => $c->revoked_at?->toIso8601String(),
        ] : null;

        // Balises Open Graph, aussi transmises à la vue racine pour les robots sans JavaScript.
        $og = [
            'title' => $c && $c->isValid() ? $c->kind->label().' « '.$c->title.' » · '.$c->holder_name : 'Vérifier un certificat · '.$site,
            'description' => $c && $c->isValid()
                ? $c->kind->label().' authentique délivré par '.$site.' (n° '.$c->number.').'
                : 'Vérifiez l’authenticité d’un certificat ou d’une attestation délivré par '.$site.'.',
        ];

        return Inertia::render('Public/Certificats/Verify', [
            'state' => $state,
            'certificate' => $data,
            'code' => $code,
            'error' => $error,
            'og' => $og,
        ])->withViewData(['og' => $og]);
    }
}
