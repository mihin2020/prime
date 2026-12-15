<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Models\User;
use App\Modules\Crm\Enums\MissionStatus;
use App\Modules\Crm\Models\Mission;
use App\Modules\Crm\Models\Quote;
use Illuminate\Support\Facades\DB;

/** Missions : création depuis un devis accepté et gestion des 5 étapes. */
class MissionService
{
    /** Crée la mission d'un devis (idempotent : une seule mission par devis). */
    public function createFromQuote(Quote $quote, ?User $manager = null): Mission
    {
        return DB::transaction(function () use ($quote, $manager): Mission {
            $existing = Mission::query()->where('quote_id', $quote->id)->first();
            if ($existing !== null) {
                return $existing;
            }
            $mission = Mission::query()->create([
                'organization_id' => $quote->organization_id, 'quote_id' => $quote->id, 'title' => $quote->title,
                'status' => MissionStatus::Planned, 'manager_id' => $manager?->id ?? $quote->loadMissing('opportunity')->opportunity?->owner_id,
            ]);
            $this->seedSteps($mission);
            $mission->logs()->create(['body' => 'Mission créée à l’acceptation du devis '.$quote->number.'.']);

            return $mission;
        });
    }

    public function seedSteps(Mission $mission): void
    {
        foreach (Mission::STEPS as $i => $title) {
            $mission->steps()->firstOrCreate(['position' => $i + 1], ['title' => $title]);
        }
    }

    /** Coche ou décoche une étape ; la mission passe « en cours » puis « terminée » automatiquement. */
    public function toggleStep(Mission $mission, int $position, ?string $notes = null): void
    {
        $step = $mission->steps()->where('position', $position)->firstOrFail();
        $step->forceFill(['done_at' => $step->done_at === null ? now() : null, 'notes' => $notes ?? $step->notes])->save();
        $remaining = $mission->steps()->whereNull('done_at')->count();
        $done = $mission->steps()->whereNotNull('done_at')->count();
        $status = match (true) {
            $remaining === 0 => MissionStatus::Done,
            $done > 0 => MissionStatus::InProgress,
            default => MissionStatus::Planned,
        };
        if ($mission->status !== MissionStatus::Cancelled) {
            $mission->forceFill(['status' => $status])->save();
        }
    }
}
