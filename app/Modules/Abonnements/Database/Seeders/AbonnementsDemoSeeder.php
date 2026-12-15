<?php

declare(strict_types=1);

namespace App\Modules\Abonnements\Database\Seeders;

use App\Modules\Abonnements\Enums\PlanPeriod;
use App\Modules\Abonnements\Enums\PlanStatus;
use App\Modules\Abonnements\Models\Plan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Formules « Accès Académie » : prix de démonstration, à remplacer par le tarif réel. */
class AbonnementsDemoSeeder extends Seeder
{
    public function run(): void
    {
        $courses = Schema::hasTable('courses') ? DB::table('courses')->where('status', 'published')->pluck('ulid')->all() : [];

        $defs = [
            ['acces-academie-mensuel', 'Accès Académie', PlanPeriod::Monthly, 15000, 'Tous les cours en ligne de l’Académie, sans engagement, résiliable à tout moment.', 1],
            ['acces-academie-annuel', 'Accès Académie', PlanPeriod::Annual, 150000, 'Tous les cours en ligne de l’Académie pendant 12 mois : deux mois offerts par rapport au mensuel.', 2],
        ];
        foreach ($defs as [$slug, $name, $period, $price, $description, $position]) {
            $plan = Plan::query()->updateOrCreate(['slug' => $slug], [
                'name' => $name, 'description' => $description, 'price' => $price, 'period' => $period,
                'trial_days' => 0, 'status' => PlanStatus::Active, 'position' => $position,
            ]);
            $plan->syncCourses($courses);
        }
    }
}
