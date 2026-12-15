<?php

declare(strict_types=1);

namespace App\Modules\Metier\Http\Controllers\Organisation;

use App\Modules\Metier\Enums\DiagnosticStatus;
use App\Modules\Metier\Enums\VisitStatus;
use App\Modules\Metier\Models\CharterDistribution;
use App\Modules\Metier\Models\Diagnostic;
use App\Modules\Metier\Models\ImpactIndicator;
use App\Modules\Metier\Models\MysteryVisit;
use App\Modules\Metier\Services\Reports;
use App\Modules\Metier\Services\ScoreCalculator;
use App\Modules\Organisation\Services\OrganizationContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

/** Espace organisation : ses diagnostics, rapports de visite et chartes (scoping strict par organization_id). */
class PrestationsController
{
    public function __construct(private readonly OrganizationContext $context) {}

    public function index(Request $request): Response
    {
        $org = $this->context->require($request->user());

        return Inertia::render('Organisation/Metier/Index', [
            'organization' => $org->name,
            'diagnostics' => Diagnostic::query()->where('organization_id', $org->id)->where('status', DiagnosticStatus::Completed->value)->orderByDesc('completed_at')->get()
                ->map(fn ($d) => ['ulid' => $d->ulid, 'title' => $d->title, 'date' => $d->completed_at?->toDateString(), 'score' => ScoreCalculator::diagnostic($d->template_snapshot, $d->responses()->get())['global'], 'pdf' => route('organisation.metier.diagnostic.pdf', $d)])->values(),
            // Aucune mention de l'évaluateur : le site visité ne le connaît jamais.
            'visits' => MysteryVisit::query()->where('organization_id', $org->id)->where('status', VisitStatus::Submitted->value)->orderByDesc('visit_date')->get()
                ->map(fn ($v) => ['ulid' => $v->ulid, 'site_name' => $v->site_name, 'date' => $v->visit_date->toDateString(), 'score' => $v->score_global, 'sections' => $v->section_scores ?? []])->values(),
            'charters' => CharterDistribution::query()->where('organization_id', $org->id)->with('charter')->withCount('acknowledgements')->orderByDesc('id')->get()
                ->map(fn ($d) => ['title' => $d->charter->title, 'version' => $d->version, 'acknowledged' => $d->acknowledgements_count, 'link' => URL::signedRoute('metier.charter.show', ['distribution' => $d->ulid])])->values(),
            'indicators' => ImpactIndicator::query()->where('organization_id', $org->id)->with('measurements')->get()
                ->map(fn ($i) => ['name' => $i->name, 'unit' => $i->unit, 'baseline' => $i->baseline, 'target' => $i->target, 'latest' => $i->measurements->sortBy('measured_on')->last()?->value])->values(),
        ]);
    }

    public function diagnosticPdf(Request $request, Diagnostic $diagnostic)
    {
        $org = $this->context->require($request->user());
        abort_unless($diagnostic->organization_id === $org->id && $diagnostic->status === DiagnosticStatus::Completed, 404);

        return Reports::diagnostic($diagnostic)->stream('diagnostic-360.pdf');
    }
}
