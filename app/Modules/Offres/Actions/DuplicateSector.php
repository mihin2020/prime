<?php

declare(strict_types=1);

namespace App\Modules\Offres\Actions;

use App\Models\User;
use App\Modules\Offres\Enums\PublishStatus;
use App\Modules\Offres\Models\Formula;
use App\Modules\Offres\Models\Sector;
use App\Modules\Offres\Support\Slugger;
use Illuminate\Support\Facades\DB;

/**
 * Duplique un secteur en brouillon (OFF-10) : mêmes éléments du catalogue (réutilisés),
 * formules dupliquées et rattachées au nouveau secteur seulement.
 */
class DuplicateSector
{
    public function __construct(private readonly DuplicateFormula $duplicateFormula) {}

    public function handle(Sector $sector, ?User $author = null): Sector
    {
        return DB::transaction(function () use ($sector, $author) {
            $sector->loadMissing(['items', 'formulas']);
            $copy = $sector->replicate(['ulid', 'slug']);
            $copy->name = $sector->name.' (copie)';
            $copy->slug = Slugger::unique(Sector::class, $copy->name);
            $copy->status = PublishStatus::Draft;
            $copy->position = (int) Sector::query()->max('position') + 1;
            $copy->save();

            $copy->items()->sync($sector->items->pluck('id')->all());
            foreach ($sector->formulas as $formula) {
                /** @var Formula $formula */
                $this->duplicateFormula->handle($formula, $author, [$copy->id], renamed: false);
            }

            return $copy;
        });
    }
}
