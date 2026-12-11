<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tableau de bord d'administration. Les modules ajoutent leurs indicateurs
 * en s'enregistrant dans le conteneur sous l'étiquette « admin.kpis ».
 */
class DashboardController
{
    public function __invoke(): Response
    {
        $kpis = [
            ['label' => 'Utilisateurs', 'value' => User::query()->count(), 'hint' => 'comptes actifs et inactifs'],
            ['label' => 'Apprenants', 'value' => User::role('student')->count(), 'hint' => 'rôle apprenant'],
        ];

        foreach (app()->tagged('admin.kpis') as $provider) {
            $kpis = [...$kpis, ...$provider->kpis()];
        }

        return Inertia::render('Admin/Dashboard', ['kpis' => $kpis]);
    }
}
