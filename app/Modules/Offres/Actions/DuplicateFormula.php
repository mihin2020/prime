<?php

declare(strict_types=1);

namespace App\Modules\Offres\Actions;

use App\Models\User;
use App\Modules\Offres\Enums\PublishStatus;
use App\Modules\Offres\Models\Formula;
use App\Modules\Offres\Support\Slugger;
use Illuminate\Support\Facades\DB;

/** Duplique une formule (composition et secteurs) en brouillon (OFF-10). */
class DuplicateFormula
{
    public function __construct(private readonly RecordFormulaVersion $versions) {}

    /**
     * @param  array<int, int>|null  $sectorIds  secteurs de la copie (par défaut : ceux de l'original)
     */
    public function handle(Formula $formula, ?User $author = null, ?array $sectorIds = null, bool $renamed = true): Formula
    {
        return DB::transaction(function () use ($formula, $author, $sectorIds, $renamed) {
            $formula->loadMissing(['formulaItems', 'sectors']);
            $copy = $formula->replicate(['ulid', 'slug']);
            if ($renamed) {
                $copy->name = $formula->name.' (copie)';
            }
            $copy->slug = Slugger::unique(Formula::class, $copy->name);
            $copy->status = PublishStatus::Draft;
            $copy->is_featured = false;
            $copy->save();

            $copy->sectors()->sync($sectorIds ?? $formula->sectors->pluck('id')->all());
            foreach ($formula->formulaItems as $fi) {
                $copy->formulaItems()->create($fi->only(['offer_item_id', 'kind', 'option_price', 'quantity', 'position']));
            }
            $this->versions->handle($copy, $author);

            return $copy;
        });
    }
}
