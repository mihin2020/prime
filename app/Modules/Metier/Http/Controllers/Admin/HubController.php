<?php

declare(strict_types=1);

namespace App\Modules\Metier\Http\Controllers\Admin;

use App\Modules\Metier\Models\Charter;
use App\Modules\Metier\Models\CoachingProgram;
use App\Modules\Metier\Models\Diagnostic;
use App\Modules\Metier\Models\DiagnosticTemplate;
use App\Modules\Metier\Models\ImpactIndicator;
use App\Modules\Metier\Models\MysteryGrid;
use App\Modules\Metier\Models\MysteryVisit;
use App\Modules\Metier\Models\OnsiteSession;
use App\Modules\Metier\Models\Survey;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Accueil des services métier : six onglets (diagnostic, visite mystère, coaching, présentiel, chartes, enquêtes). */
class HubController
{
    private const TABS = ['diagnostic', 'mystere', 'coaching', 'presentiel', 'chartes', 'enquetes'];

    public function index(Request $request): Response
    {
        $tab = in_array($request->query('onglet'), self::TABS, true) ? (string) $request->query('onglet') : 'diagnostic';
        $user = $request->user();
        $can = fn (string $p): bool => $user->hasRole('super-admin') || $user->can($p);
        $perms = ['diagnostic' => 'metier.diagnostic.view', 'mystere' => 'metier.mystery.view', 'coaching' => 'metier.coaching.view', 'presentiel' => 'metier.session.view', 'chartes' => 'metier.charter.view', 'enquetes' => 'metier.survey.view'];
        $visibleTabs = array_values(array_filter(self::TABS, fn ($t) => $can($perms[$t])));
        abort_if($visibleTabs === [], 403);
        if (! in_array($tab, $visibleTabs, true)) {
            $tab = $visibleTabs[0];
        }

        $data = ['tab' => $tab, 'tabs' => $visibleTabs, 'staff' => MysteryController::evaluators()->map(fn ($u) => ['id' => $u->id, 'name' => $u->name])->values()];

        $data += match ($tab) {
            'diagnostic' => [
                'templates' => DiagnosticTemplate::query()->orderBy('name')->get()->map(fn ($t) => ['id' => $t->id, 'ulid' => $t->ulid, 'name' => $t->name, 'sector' => $t->sector, 'dimensions' => count($t->dimensions)])->values(),
                'diagnostics' => Diagnostic::query()->orderByDesc('id')->limit(50)->get()->map(fn ($d) => ['ulid' => $d->ulid, 'title' => $d->title, 'client_name' => $d->client_name, 'status_label' => $d->status->label(), 'status_tone' => $d->status->tone()])->values(),
            ],
            'mystere' => [
                'grids' => MysteryGrid::query()->orderBy('name')->get()->map(fn ($g) => ['id' => $g->id, 'ulid' => $g->ulid, 'name' => $g->name, 'sector' => $g->sector, 'sections' => count($g->sections)])->values(),
                'visits' => MysteryVisit::query()->with('evaluator')->orderByDesc('visit_date')->limit(50)->get()->map(fn ($v) => ['ulid' => $v->ulid, 'site_name' => $v->site_name, 'visit_date' => $v->visit_date->toDateString(), 'evaluator' => $v->evaluator?->name, 'score' => $v->score_global, 'status_label' => $v->status->label(), 'status_tone' => $v->status->tone()])->values(),
            ],
            'coaching' => [
                'programs' => CoachingProgram::query()->withCount('sessions')->orderByDesc('id')->limit(50)->get()->map(fn ($p) => ['ulid' => $p->ulid, 'title' => $p->title, 'kind_label' => $p->kind->label(), 'coachee_name' => $p->coachee_name, 'planned' => $p->planned_sessions, 'done' => $p->sessions_count, 'status' => $p->status])->values(),
            ],
            'presentiel' => [
                'sessions' => OnsiteSession::query()->withCount('participants')->orderByDesc('starts_at')->limit(50)->get()->map(fn ($s) => ['ulid' => $s->ulid, 'title' => $s->title, 'location' => $s->location, 'starts_at' => $s->starts_at->format('Y-m-d H:i'), 'capacity' => $s->capacity, 'count' => $s->participants_count])->values(),
            ],
            'chartes' => [
                'charters' => Charter::query()->withCount('distributions')->orderBy('title')->get()->map(fn ($c) => ['ulid' => $c->ulid, 'title' => $c->title, 'sector' => $c->sector, 'version' => $c->version, 'distributions' => $c->distributions_count])->values(),
            ],
            'enquetes' => [
                'surveys' => Survey::query()->withCount('responses')->orderByDesc('id')->limit(50)->get()->map(fn ($s) => ['ulid' => $s->ulid, 'title' => $s->title, 'anonymous' => $s->anonymous, 'responses' => $s->responses_count, 'status_label' => $s->status->label(), 'status_tone' => $s->status->tone()])->values(),
                'indicators' => ImpactIndicator::query()->orderBy('name')->get()->map(fn ($i) => ['ulid' => $i->ulid, 'name' => $i->name, 'unit' => $i->unit, 'baseline' => $i->baseline, 'target' => $i->target])->values(),
            ],
        };

        return Inertia::render('Admin/Metier/Index', $data);
    }
}
