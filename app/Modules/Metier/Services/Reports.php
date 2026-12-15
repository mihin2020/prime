<?php

declare(strict_types=1);

namespace App\Modules\Metier\Services;

use App\Modules\Metier\Models\Diagnostic;
use App\Modules\Metier\Models\MysteryVisit;
use App\Modules\Metier\Models\OnsiteParticipant;
use App\Modules\Metier\Models\OnsiteSession;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;

/** Rapports PDF (dompdf). Les rapports de visite mystère ne mentionnent jamais l'évaluateur. */
final class Reports
{
    public static function diagnostic(Diagnostic $d): DomPdf
    {
        $d->loadMissing('responses');
        $result = ScoreCalculator::diagnostic($d->template_snapshot, $d->responses);
        $svg = RadarSvg::render($result['dimensions']);

        return Pdf::loadView('pdf.metier.diagnostic', [
            'diagnostic' => $d,
            'result' => $result,
            'radar' => $svg === '' ? null : 'data:image/svg+xml;base64,'.base64_encode($svg),
            'recommendations' => $d->recommendations ?? ScoreCalculator::recommendations($result),
        ])->setPaper('a4');
    }

    public static function visit(MysteryVisit $v): DomPdf
    {
        $v->loadMissing('photos');

        return Pdf::loadView('pdf.metier.visite', [
            'visit' => $v,
            'sections' => $v->grid_snapshot['sections'] ?? [],
            'answers' => $v->answers ?? [],
        ])->setPaper('a4');
    }

    public static function attendance(OnsiteSession $s): DomPdf
    {
        $s->loadMissing('participants');

        return Pdf::loadView('pdf.metier.emargement', ['session' => $s])->setPaper('a4', 'landscape');
    }

    public static function certificate(OnsiteSession $s, OnsiteParticipant $p): DomPdf
    {
        return Pdf::loadView('pdf.metier.attestation', ['session' => $s, 'participant' => $p])->setPaper('a4', 'landscape');
    }
}
