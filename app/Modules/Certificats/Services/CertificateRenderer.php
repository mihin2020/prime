<?php

declare(strict_types=1);

namespace App\Modules\Certificats\Services;

use App\Core\Settings\Branding;
use App\Modules\Certificats\Enums\CertificateKind;
use App\Modules\Certificats\Models\Certificate;
use App\Modules\Certificats\Models\CertificateTemplate;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Génération du PDF A4 (dompdf) : gabarit Blade pdf.certificats.certificate,
 * logo, signature numérisée, QR code PNG inline vers la page de vérification publique.
 */
class CertificateRenderer
{
    public const DISK = 'local';

    /** Contenu du PDF stocké ; le régénère s'il manque. */
    public function contents(Certificate $certificate): string
    {
        $disk = Storage::disk(self::DISK);
        if ($certificate->pdf_path === null || ! $disk->exists($certificate->pdf_path)) {
            $this->store($certificate);
        }

        return (string) $disk->get((string) $certificate->pdf_path);
    }

    /** (Re)génère et stocke le PDF sur le disque privé. */
    public function store(Certificate $certificate): void
    {
        $path = 'certificats/'.$certificate->year.'/'.$certificate->number.'.pdf';
        Storage::disk(self::DISK)->put($path, $this->render($certificate));
        if ($certificate->pdf_path !== $path) {
            $certificate->forceFill(['pdf_path' => $path])->save();
        }
    }

    public function render(Certificate $certificate): string
    {
        $certificate->loadMissing('template');
        $template = $certificate->template ?? TemplateDefaults::fallback($certificate->kind);

        return $this->pdf($template, [
            'holder_name' => $certificate->holder_name,
            'title' => $certificate->title,
            'issued_at' => $certificate->issued_at,
            'hours' => $certificate->hours,
            'score' => $certificate->score,
            'instructor' => $certificate->instructor_name,
            'number' => $certificate->number,
            'code' => $certificate->formattedCode(),
            'verify_url' => $certificate->verificationUrl(),
            'kind' => $certificate->kind,
            'compliance_note' => $certificate->compliance_note,
            'revoked' => ! $certificate->isValid(),
        ]);
    }

    /** Aperçu d'un modèle avec des données fictives (CRT-02). */
    public function preview(CertificateTemplate $template): string
    {
        return $this->pdf($template, [
            'holder_name' => 'Awa OUÉDRAOGO',
            'title' => 'Communication verbale et non verbale',
            'issued_at' => now(),
            'hours' => 2.5,
            'score' => $template->kind === CertificateKind::Certificate ? 92.0 : null,
            'instructor' => 'Aissata Aisha BELEM ép. SOULAMA',
            'number' => 'PRA-CERT-'.now()->year.'-00000',
            'code' => 'APERC-U0000',
            'verify_url' => route('certificates.verify.form'),
            'kind' => $template->kind,
            'compliance_note' => $template->compliance_note,
            'revoked' => false,
            'preview' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function pdf(CertificateTemplate $template, array $data): string
    {
        /** @var Carbon $date */
        $date = $data['issued_at'];
        $values = [
            'nom' => $data['holder_name'],
            'formation' => $data['title'],
            'date' => self::longDate($date),
            'heures' => self::hours($data['hours']),
            'note' => $data['score'] !== null ? self::score($data['score']) : null,
            'formatrice' => $data['instructor'],
        ];

        $details = array_values(array_filter([
            // La durée n'est pas répétée si le texte du modèle la mentionne déjà.
            str_contains($template->body, '{{heures}}') ? null : $values['heures'],
            $values['note'] !== null ? 'note finale '.$values['note'] : null,
        ]));

        $landscape = $template->orientation->value === 'landscape';

        return Pdf::loadView('pdf.certificats.certificate', [
            'template' => $template,
            'data' => $data,
            'bodyHtml' => self::bodyHtml($template->body, $values),
            'details' => $details,
            'dateLabel' => $values['date'],
            'awardedTo' => $data['kind']->awardedTo(),
            'landscape' => $landscape,
            'logo' => app(Branding::class)->logoDataUri(),
            'signature' => $this->signatureDataUri($template),
            'qr' => $this->qr((string) $data['verify_url']),
        ])->setPaper('a4', $landscape ? 'landscape' : 'portrait')->output();
    }

    /**
     * Corps du modèle : le texte saisi est échappé, puis chaque variable est remplacée
     * par sa valeur échappée (la formation en gras). Aucune balise saisie n'est interprétée.
     *
     * @param  array<string, ?string>  $values
     */
    public static function bodyHtml(string $body, array $values): string
    {
        $html = e($body);

        $html = (string) preg_replace_callback('/\{\{\s*([a-z]+)\s*\}\}/', function (array $m) use ($values): string {
            if (! array_key_exists($m[1], $values)) {
                return $m[0];
            }
            $value = e($values[$m[1]] ?? '—');

            return $m[1] === 'formation' || $m[1] === 'nom' ? '<strong>'.$value.'</strong>' : $value;
        }, $html);

        return nl2br($html, false);
    }

    public static function longDate(Carbon $date): string
    {
        return $date->copy()->locale('fr')->translatedFormat('j F Y');
    }

    /** 18 → « 18 h », 2.5 → « 2 h 30 ». */
    public static function hours(?float $hours): ?string
    {
        if ($hours === null || $hours <= 0) {
            return null;
        }
        $h = (int) floor($hours);
        $m = (int) round(($hours - $h) * 60);

        return $m > 0 ? sprintf('%d h %02d', $h, $m) : $h.' h';
    }

    public static function score(float $score): string
    {
        return rtrim(rtrim(number_format($score, 1, ',', ' '), '0'), ',').' %';
    }

    public function qr(string $url): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => true,
            'eccLevel' => EccLevel::M,
            'scale' => 6,
            'addQuietzone' => true,
        ]);

        return (new QRCode($options))->render($url);
    }

    private function signatureDataUri(CertificateTemplate $template): ?string
    {
        if (! $template->signature_path) {
            return null;
        }
        $disk = Storage::disk(self::DISK);
        if (! $disk->exists($template->signature_path)) {
            return null;
        }
        $mime = str_ends_with(strtolower($template->signature_path), '.png') ? 'image/png' : 'image/jpeg';

        return 'data:'.$mime.';base64,'.base64_encode((string) $disk->get($template->signature_path));
    }
}
