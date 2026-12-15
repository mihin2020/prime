<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tableau de bord d'administration. Les modules ajoutent leurs indicateurs
 * en s'enregistrant dans le conteneur sous l'étiquette « admin.kpis ».
 * Les données des autres modules sont lues par requêtes gardées par Schema::hasTable.
 */
class DashboardController
{
    public function __invoke(): Response
    {
        $weekStart = now()->startOfWeek();
        $kpis = [
            ['label' => 'Utilisateurs', 'value' => User::query()->count(), 'hint' => 'comptes actifs et inactifs'],
            ['label' => 'Apprenants', 'value' => User::role('student')->count(), 'hint' => 'rôle apprenant'],
            ['label' => 'Inscrits cette semaine', 'value' => User::query()->where('created_at', '>=', $weekStart)->count(), 'hint' => 'depuis lundi'],
        ];

        if (Schema::hasTable('orders')) {
            $monthOrders = DB::table('orders')->whereNotNull('paid_at')->where('paid_at', '>=', now()->startOfMonth());
            $kpis[] = ['label' => 'Commandes payées (mois)', 'value' => (clone $monthOrders)->count(), 'hint' => 'depuis le 1er du mois'];
            $kpis[] = ['label' => 'Chiffre d’affaires (mois)', 'value' => number_format((int) (clone $monthOrders)->sum('paid_amount'), 0, ',', ' ').' FCFA', 'hint' => 'encaissé'];
        }
        if (Schema::hasTable('quote_requests')) {
            $kpis[] = ['label' => 'Demandes de devis', 'value' => DB::table('quote_requests')->where('status', 'new')->count(), 'hint' => 'nouvelles, à traiter'];
        }

        foreach (app()->tagged('admin.kpis') as $provider) {
            $kpis = [...$kpis, ...$provider->kpis()];
        }

        return Inertia::render('Admin/Dashboard', [
            'kpis' => $kpis,
            'signups' => $this->signupsByWeek(),
            'sessions' => $this->upcomingSessions(),
        ]);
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
}
