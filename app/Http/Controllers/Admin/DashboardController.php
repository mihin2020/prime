<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tableau de bord d'administration : ce qui attend une action, les chiffres clés avec leur évolution,
 * les graphiques, les cohortes en cours, les prochaines séances et les derniers mouvements.
 * Les modules ajoutent leurs indicateurs en s'enregistrant sous l'étiquette « admin.kpis ».
 * Les données des autres modules sont lues par requêtes gardées par Schema::hasTable.
 */
class DashboardController
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $extra = [];
        foreach (app()->tagged('admin.kpis') as $provider) {
            $extra = [...$extra, ...$provider->kpis()];
        }

        return Inertia::render('Admin/Dashboard', [
            'hello' => ['name' => $user->first_name ?: Str::before($user->name, ' '), 'today' => now()->toIso8601String()],
            'todo' => $this->todo($request),
            'kpis' => $this->kpis(),
            'extraKpis' => $extra,
            'signups' => $this->signupsByWeek(),
            'revenue' => $this->revenueByMonth(),
            'cohorts' => $this->cohorts(),
            'sessions' => $this->upcomingSessions(),
            'orders' => $this->latestOrders(),
            'members' => $this->latestMembers(),
        ]);
    }

    /**
     * Ce qui attend une action de l'équipe. Les lignes sans objet (compte nul, module absent, droit manquant) sont omises.
     *
     * @return list<array{key: string, label: string, count: int, href: string, tone: string}>
     */
    private function todo(Request $request): array
    {
        $user = $request->user();
        $items = [];
        $add = function (string $key, string $label, int $count, string $route, string $permission, string $tone = 'warn') use (&$items, $user): void {
            if ($count > 0 && Route::has($route) && $user->can($permission)) {
                $items[] = ['key' => $key, 'label' => $label, 'count' => $count, 'href' => route($route), 'tone' => $tone];
            }
        };

        if (Schema::hasTable('quote_requests')) {
            $add('quotes', 'demande(s) de devis à traiter', DB::table('quote_requests')->where('status', 'new')->count(), 'admin.pages.quotes.index', 'cms.page.view');
        }
        if (Schema::hasTable('contact_messages')) {
            $add('messages', 'message(s) de contact non lu(s)', DB::table('contact_messages')->where('status', 'new')->count(), 'admin.pages.messages.index', 'cms.page.view', 'info');
        }
        if (Schema::hasTable('orders')) {
            $add('proofs', 'paiement(s) à valider (preuve reçue)', DB::table('orders')->where('status', 'awaiting_proof')->count(), 'admin.orders.index', 'commerce.order.view');
        }
        if (Schema::hasTable('live_participants') && Schema::hasTable('cohort_sessions')) {
            $add('live', 'participant(s) de classe en direct à rapprocher', DB::table('live_participants')->where('status', 'pending')->whereNotNull('cohort_session_id')->count(), 'admin.live.index', 'live.session.manage', 'info');
        }

        return $items;
    }

    /** @return list<array<string, mixed>> */
    private function kpis(): array
    {
        $weekStart = now()->startOfWeek();
        $prevWeek = $weekStart->copy()->subWeek();
        $monthStart = now()->startOfMonth();
        $prevMonth = $monthStart->copy()->subMonth();

        $learners = User::role('student')->count();
        $newThisWeek = User::role('student')->where('users.created_at', '>=', $weekStart)->count();
        $newPrevWeek = User::role('student')->whereBetween('users.created_at', [$prevWeek, $weekStart])->count();

        $kpis = [[
            'key' => 'learners', 'label' => 'Apprenants', 'kind' => 'number', 'value' => $learners,
            'sub' => $newThisWeek.' nouveau(x) cette semaine', 'delta' => $this->delta($newThisWeek, $newPrevWeek), 'deltaLabel' => 'vs semaine dernière',
            'href' => Route::has('admin.users.index') ? route('admin.users.index') : null,
        ]];

        if (Schema::hasTable('orders')) {
            $paid = fn (Carbon $from, ?Carbon $to = null) => DB::table('orders')->whereNotNull('paid_at')->where('paid_at', '>=', $from)->when($to, fn ($q) => $q->where('paid_at', '<', $to));
            $revenue = (int) $paid($monthStart)->sum('paid_amount');
            $prevRevenue = (int) $paid($prevMonth, $monthStart)->sum('paid_amount');
            $orders = $paid($monthStart)->count();
            $prevOrders = $paid($prevMonth, $monthStart)->count();
            $href = Route::has('admin.orders.index') ? route('admin.orders.index') : null;
            $kpis[] = ['key' => 'revenue', 'label' => 'Chiffre d’affaires du mois', 'kind' => 'money', 'value' => $revenue, 'sub' => 'encaissé depuis le 1er', 'delta' => $this->delta($revenue, $prevRevenue, 1), 'deltaLabel' => 'vs mois dernier', 'href' => $href];
            $kpis[] = ['key' => 'orders', 'label' => 'Commandes payées', 'kind' => 'number', 'value' => $orders, 'sub' => 'ce mois-ci', 'delta' => $this->delta($orders, $prevOrders), 'deltaLabel' => 'vs mois dernier', 'href' => $href];
        }

        $active = 0;
        if (Schema::hasTable('cohort_enrollments')) {
            $active += DB::table('cohort_enrollments')->where('status', 'active')->count();
        }
        if (Schema::hasTable('course_enrollments')) {
            $active += DB::table('course_enrollments')->where('status', 'active')->count();
        }
        $kpis[] = ['key' => 'enrolled', 'label' => 'Inscriptions actives', 'kind' => 'number', 'value' => $active, 'sub' => 'cohortes et cours en ligne', 'delta' => null, 'deltaLabel' => null, 'href' => Route::has('admin.programmes.index') ? route('admin.programmes.index') : null];

        return $kpis;
    }

    /** Évolution en pourcentage ; null quand la période précédente est trop petite pour une comparaison honnête (5 unités au moins). */
    private function delta(int $now, int $before, int $minBase = 5): ?int
    {
        return $before >= $minBase ? (int) round(($now - $before) / $before * 100) : null;
    }

    /** @return list<array{label: string, value: int}> inscriptions des 8 dernières semaines */
    private function signupsByWeek(): array
    {
        $start = now()->startOfWeek()->subWeeks(7);
        $counts = User::query()->where('created_at', '>=', $start)->pluck('created_at')
            ->countBy(fn ($d) => $d->copy()->startOfWeek()->format('Y-m-d'));

        return collect(range(0, 7))->map(function (int $i) use ($start, $counts): array {
            $week = $start->copy()->addWeeks($i);

            return ['label' => $week->format('d/m'), 'value' => (int) ($counts[$week->format('Y-m-d')] ?? 0)];
        })->all();
    }

    /** @return list<array{label: string, value: int}> chiffre d'affaires encaissé des 6 derniers mois */
    private function revenueByMonth(): array
    {
        if (! Schema::hasTable('orders')) {
            return [];
        }
        $start = now()->startOfMonth()->subMonths(5);
        $sums = DB::table('orders')->whereNotNull('paid_at')->where('paid_at', '>=', $start)->get(['paid_at', 'paid_amount'])
            ->groupBy(fn ($o) => Carbon::parse($o->paid_at)->format('Y-m'))->map(fn ($rows) => (int) $rows->sum('paid_amount'));

        return collect(range(0, 5))->map(function (int $i) use ($start, $sums): array {
            $month = $start->copy()->addMonths($i);

            return ['label' => $month->locale('fr')->isoFormat('MMM'), 'value' => (int) ($sums[$month->format('Y-m')] ?? 0)];
        })->all();
    }

    /** @return list<array<string, mixed>> */
    private function cohorts(): array
    {
        if (! Schema::hasTable('cohorts')) {
            return [];
        }
        $rows = DB::table('cohorts')->whereNull('deleted_at')->whereIn('status', ['open', 'full', 'running'])->orderBy('starts_on')->limit(4)->get(['id', 'name', 'status', 'capacity', 'starts_on', 'ends_on']);
        $enrolled = Schema::hasTable('cohort_enrollments')
            ? DB::table('cohort_enrollments')->whereIn('cohort_id', $rows->pluck('id'))->where('status', 'active')->selectRaw('cohort_id, count(*) as n')->groupBy('cohort_id')->pluck('n', 'cohort_id')
            : collect();

        return $rows->map(fn (object $c): array => [
            'name' => $c->name, 'status' => $c->status, 'capacity' => (int) $c->capacity, 'enrolled' => (int) ($enrolled[$c->id] ?? 0),
            'starts_on' => $c->starts_on, 'ends_on' => $c->ends_on,
        ])->all();
    }

    /** @return list<array<string, mixed>> */
    private function upcomingSessions(): array
    {
        if (! Schema::hasTable('cohort_sessions')) {
            return [];
        }

        return DB::table('cohort_sessions as s')->join('cohorts as c', 'c.id', '=', 's.cohort_id')
            ->whereNull('c.deleted_at')->where('s.status', 'scheduled')->where('s.starts_at', '>=', now())->orderBy('s.starts_at')->limit(5)
            ->get(['s.number', 's.title', 's.starts_at', 'c.name as cohort'])
            ->map(fn (object $r): array => ['title' => $r->title ?: 'Séance '.$r->number, 'cohort' => $r->cohort, 'starts_at' => Carbon::parse($r->starts_at, 'UTC')->toIso8601String()])->all();
    }

    /** @return list<array<string, mixed>> */
    private function latestOrders(): array
    {
        if (! Schema::hasTable('orders')) {
            return [];
        }

        return DB::table('orders as o')->leftJoin('users as u', 'u.id', '=', 'o.user_id')->orderByDesc('o.created_at')->limit(5)
            ->get(['o.reference', 'o.status', 'o.total_amount', 'o.created_at', 'u.name as customer'])
            ->map(fn (object $o): array => [
                'reference' => $o->reference, 'status' => $o->status, 'total' => (int) $o->total_amount,
                'customer' => $o->customer ?: 'Client', 'at' => Carbon::parse($o->created_at, 'UTC')->toIso8601String(),
            ])->all();
    }

    /** @return list<array<string, mixed>> */
    private function latestMembers(): array
    {
        return User::query()->latest()->limit(5)->get()->map(fn (User $u): array => [
            'name' => $u->name, 'initials' => $u->initials(), 'at' => $u->created_at?->toIso8601String(),
            'role' => $u->getRoleNames()->first(),
        ])->all();
    }
}
