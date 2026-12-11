<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Http\Controllers\Public;

use App\Modules\Programmes\Enums\CohortStatus;
use App\Modules\Programmes\Enums\EnrollmentSource;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Models\Programme;
use App\Modules\Programmes\Services\QrCodeRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** QR code et lien court d'inscription (COH-10). */
class RegistrationLinkController
{
    /** QR code PNG ou SVG pointant vers le lien court de la cohorte. */
    public function qr(Request $request, Programme $programme, Cohort $cohort, string $format, QrCodeRenderer $renderer): Response
    {
        $isStaff = $request->user()?->can('programmes.programme.view') ?? false;
        abort_unless($isStaff || ($programme->isPublished() && $cohort->status !== CohortStatus::Draft), 404);

        $content = $renderer->render(route('programmes.short', $cohort->short_code), $format);
        $headers = ['Content-Type' => $renderer->mime($format), 'Cache-Control' => 'public, max-age=86400'];
        if ($request->boolean('download')) {
            $headers['Content-Disposition'] = 'attachment; filename="qr-'.$cohort->short_code.'.'.$format.'"';
        }

        return response($content, 200, $headers);
    }

    /**
     * Lien court /i/{code} : mémorise la source (QR code par défaut, ou ?src=lien|whatsapp)
     * puis redirige vers la fiche du programme, cohorte présélectionnée.
     */
    public function short(Request $request, string $code): RedirectResponse
    {
        $cohort = Cohort::query()->where('short_code', $code)->with('programme')->firstOrFail();

        $source = match ($request->query('src')) {
            'lien', 'link' => EnrollmentSource::Link,
            'whatsapp', 'wa' => EnrollmentSource::Whatsapp,
            default => EnrollmentSource::Qr,
        };
        $request->session()->put('programmes.source', $source->value);
        $request->session()->put('programmes.source_cohort', $cohort->ulid);

        return redirect()->route('programmes.show', ['programme' => $cohort->programme->slug, 'cohorte' => $cohort->ulid]);
    }
}
