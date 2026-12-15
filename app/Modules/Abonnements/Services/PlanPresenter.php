<?php

declare(strict_types=1);

namespace App\Modules\Abonnements\Services;

use App\Modules\Abonnements\Models\Plan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Données de formule pour les pages (titres des cours inclus lus sans importer le module Cours). */
class PlanPresenter
{
    /** @return array<string, string> ulid => titre */
    public function courseTitles(): array
    {
        if (! Schema::hasTable('courses')) {
            return [];
        }

        return DB::table('courses')->orderBy('title')->pluck('title', 'ulid')->all();
    }

    /**
     * @param  array<string, string>  $titles
     * @return array<string, mixed>
     */
    public function toArray(Plan $plan, array $titles): array
    {
        $ulids = $plan->courseUlids();

        return [
            'ulid' => $plan->ulid,
            'name' => $plan->name,
            'slug' => $plan->slug,
            'description' => $plan->description,
            'price' => $plan->price,
            'period' => $plan->period->value,
            'period_label' => $plan->period->label(),
            'period_unit' => $plan->period->unit(),
            'trial_days' => $plan->trial_days,
            'status' => $plan->status->value,
            'status_label' => $plan->status->label(),
            'position' => $plan->position,
            'course_ulids' => $ulids,
            'courses' => array_values(array_filter(array_map(fn (string $u) => $titles[$u] ?? null, $ulids))),
        ];
    }
}
