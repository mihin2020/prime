<?php

declare(strict_types=1);

namespace App\Modules\Certificats\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Certificats\Enums\CertificateKind;
use App\Modules\Certificats\Enums\TemplateDesign;
use App\Modules\Certificats\Enums\TemplateOrientation;
use App\Modules\Certificats\Http\Requests\TemplateRequest;
use App\Modules\Certificats\Models\CertificateTemplate;
use App\Modules\Certificats\Services\CertificateRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

/** Modèles de certificats (maquette AdminCertificats) : CRUD, signature privée, aperçu PDF. */
class TemplateController extends Controller
{
    public function index(): InertiaResponse
    {
        $templates = CertificateTemplate::query()->withCount('certificates')->orderBy('kind')->orderByDesc('is_default')->orderBy('name')->get()
            ->map(fn (CertificateTemplate $t) => [
                ...$t->only(['ulid', 'name', 'primary_color', 'accent_color', 'heading', 'body', 'compliance_note', 'signatory_name', 'signatory_title', 'is_active', 'is_default']),
                'kind' => $t->kind->value,
                'orientation' => $t->orientation->value,
                'design' => $t->design->value,
                'signature_url' => $t->signature_path ? route('admin.certificates.templates.signature', $t) : null,
                'preview_url' => route('admin.certificates.templates.preview', $t),
                'certificates_count' => $t->certificates_count,
            ]);

        return Inertia::render('Admin/Certificats/Templates', [
            'templates' => $templates,
            'kinds' => CertificateKind::options(),
            'orientations' => TemplateOrientation::options(),
            'designs' => TemplateDesign::options(),
            'variables' => CertificateTemplate::VARIABLES,
        ]);
    }

    public function store(TemplateRequest $request): RedirectResponse
    {
        $template = new CertificateTemplate;
        $this->save($template, $request);

        return redirect()->route('admin.certificates.templates.index', ['modele' => $template->ulid])->with('success', 'Modèle créé.');
    }

    public function update(TemplateRequest $request, CertificateTemplate $template): RedirectResponse
    {
        $this->save($template, $request);

        return redirect()->route('admin.certificates.templates.index', ['modele' => $template->ulid])->with('success', 'Modèle enregistré.');
    }

    public function destroy(CertificateTemplate $template): RedirectResponse
    {
        // Les certificats déjà délivrés gardent leurs données figées ; leur PDF existant est conservé.
        if ($template->signature_path) {
            Storage::disk(CertificateRenderer::DISK)->delete($template->signature_path);
        }
        $template->delete();
        activity('certificats')->log('Modèle de certificat supprimé : '.$template->name);

        return redirect()->route('admin.certificates.templates.index')->with('success', 'Modèle supprimé.');
    }

    public function preview(CertificateTemplate $template, CertificateRenderer $renderer): Response
    {
        return response($renderer->preview($template), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="apercu-modele.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function signature(CertificateTemplate $template): Response
    {
        $disk = Storage::disk(CertificateRenderer::DISK);
        abort_unless($template->signature_path && $disk->exists($template->signature_path), 404);

        return response((string) $disk->get($template->signature_path), 200, [
            'Content-Type' => str_ends_with($template->signature_path, '.png') ? 'image/png' : 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function save(CertificateTemplate $template, TemplateRequest $request): void
    {
        $data = $request->safe()->except(['signature', 'remove_signature', 'is_default']);
        $template->fill($data);
        $template->save();

        $disk = Storage::disk(CertificateRenderer::DISK);
        if ($request->boolean('remove_signature') && $template->signature_path) {
            $disk->delete($template->signature_path);
            $template->forceFill(['signature_path' => null])->save();
        }
        if ($file = $request->file('signature')) {
            if ($template->signature_path) {
                $disk->delete($template->signature_path);
            }
            $path = $file->storeAs('certificats/signatures', $template->ulid.'.'.$file->guessExtension(), CertificateRenderer::DISK);
            $template->forceFill(['signature_path' => $path])->save();
        }

        if ($request->boolean('is_default')) {
            $template->makeDefault();
        } elseif ($template->is_default) {
            $template->forceFill(['is_default' => false])->save();
        }

        activity('certificats')->performedOn($template)->log('Modèle de certificat enregistré');
    }
}
