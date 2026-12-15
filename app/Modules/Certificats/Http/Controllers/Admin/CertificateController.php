<?php

declare(strict_types=1);

namespace App\Modules\Certificats\Http\Controllers\Admin;

use App\Core\Modules\ModuleRegistry;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Certificats\Enums\CertificateKind;
use App\Modules\Certificats\Enums\CertificateStatus;
use App\Modules\Certificats\Http\Controllers\LearnerCertificateController;
use App\Modules\Certificats\Http\Requests\IssueCertificateRequest;
use App\Modules\Certificats\Http\Requests\RevokeCertificateRequest;
use App\Modules\Certificats\Models\Certificate;
use App\Modules\Certificats\Models\CertificateTemplate;
use App\Modules\Certificats\Services\CertificateIssuer;
use App\Modules\Certificats\Services\CertificateRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Registre des certificats : liste filtrable, délivrance manuelle, regénération, révocation (CRT-06). */
class CertificateController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'statut' => ['nullable', 'in:valid,revoked'],
            'nature' => ['nullable', 'in:certificate,attendance'],
            'origine' => ['nullable', 'string', 'max:30'],
        ]);

        $query = Certificate::query()->with('user')->latest('issued_at')
            ->when($filters['q'] ?? null, function ($q, string $term): void {
                $q->where(fn ($w) => $w->where('number', 'like', "%{$term}%")->orWhere('holder_name', 'like', "%{$term}%")
                    ->orWhere('title', 'like', "%{$term}%")->orWhereHas('user', fn ($u) => $u->where('email', 'like', "%{$term}%")));
            })
            ->when($filters['statut'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['nature'] ?? null, fn ($q, $v) => $q->where('kind', $v))
            ->when($filters['origine'] ?? null, fn ($q, $v) => $q->where('subject_type', $v));

        $page = $query->paginate(25)->withQueryString()->through(fn (Certificate $c) => LearnerCertificateController::present($c) + [
            'email' => $c->user?->email,
            'subject_type' => $c->subject_type,
            'revocation_reason' => $c->revocation_reason,
        ]);

        return Inertia::render('Admin/Certificats/Index', [
            'certificates' => $page,
            'filters' => (object) $filters,
            'kpis' => [
                'total' => Certificate::query()->count(),
                'valid' => Certificate::query()->where('status', CertificateStatus::Valid->value)->count(),
                'revoked' => Certificate::query()->where('status', CertificateStatus::Revoked->value)->count(),
            ],
            'kinds' => CertificateKind::options(),
            'statuses' => CertificateStatus::options(),
            'templates' => CertificateTemplate::query()->active()->orderBy('name')->get(['ulid', 'name', 'kind'])
                ->map(fn ($t) => ['value' => $t->ulid, 'label' => $t->name, 'kind' => $t->kind->value]),
            'canManage' => $request->user()->can('certificates.certificate.manage'),
        ]);
    }

    public function download(Certificate $certificate, CertificateRenderer $renderer): Response
    {
        return LearnerCertificateController::pdf($certificate, $renderer);
    }

    public function store(IssueCertificateRequest $request, CertificateIssuer $issuer): RedirectResponse
    {
        $user = User::query()->where('email', $request->string('email'))->firstOrFail();
        $template = $request->filled('template') ? CertificateTemplate::query()->where('ulid', $request->string('template'))->first() : null;

        $certificate = $issuer->issueManual(
            $user,
            (string) $request->string('title'),
            CertificateKind::from((string) $request->string('kind')),
            $template,
            $request->user(),
            $request->filled('hours') ? (float) $request->input('hours') : null,
            $request->filled('score') ? (float) $request->input('score') : null,
            $request->filled('instructor') ? (string) $request->string('instructor') : null,
        );

        return back()->with('success', "Certificat {$certificate->number} délivré à {$certificate->holder_name}.");
    }

    public function regenerate(Request $request, Certificate $certificate, CertificateIssuer $issuer): RedirectResponse
    {
        $issuer->regenerate($certificate, $request->user());

        return back()->with('success', "PDF du certificat {$certificate->number} régénéré.");
    }

    public function revokeForm(Certificate $certificate): InertiaResponse
    {
        return Inertia::render('Admin/Certificats/Revoke', [
            'certificate' => LearnerCertificateController::present($certificate),
        ]);
    }

    public function revoke(RevokeCertificateRequest $request, Certificate $certificate, CertificateIssuer $issuer): RedirectResponse
    {
        if (! $certificate->isValid()) {
            return redirect()->route('admin.certificates.index')->with('error', 'Ce certificat est déjà révoqué.');
        }
        $issuer->revoke($certificate, (string) $request->string('reason'), $request->user());

        return redirect()->route('admin.certificates.index')->with('success', "Certificat {$certificate->number} révoqué.");
    }

    /** Bouton « Évaluer et délivrer les certificats » de la page cohorte (module Programmes, COH-09). */
    public function evaluateCohort(string $cohort, ModuleRegistry $modules): RedirectResponse
    {
        if (! $modules->enabled('programmes') || ! array_key_exists('programmes:evaluate-certificates', Artisan::all())) {
            return back()->with('error', 'Le module Programmes n’est pas disponible.');
        }

        try {
            $code = Artisan::call('programmes:evaluate-certificates', ['cohort' => $cohort]);
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'L’évaluation de la cohorte a échoué.');
        }

        $output = trim(Artisan::output());

        return $code === 0
            ? back()->with('success', $output !== '' ? $output : 'Évaluation terminée.')
            : back()->with('error', $output !== '' ? $output : 'Cohorte introuvable.');
    }
}
