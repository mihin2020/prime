<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Date sans séance (jour férié, congé) exclue de la génération (COH-03).
 *
 * @property Carbon $date
 * @property ?string $reason
 */
class CohortExcludedDate extends Model
{
    protected $fillable = ['cohort_id', 'date', 'reason'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    /** @return BelongsTo<Cohort, $this> */
    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }
}
