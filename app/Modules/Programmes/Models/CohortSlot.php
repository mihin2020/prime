<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Créneau hebdomadaire d'une cohorte, en GMT (COH-03).
 *
 * @property int $weekday ISO 1 = lundi … 7 = dimanche
 * @property string $starts_at HH:MM:SS
 * @property string $ends_at HH:MM:SS
 */
class CohortSlot extends Model
{
    protected $fillable = ['cohort_id', 'weekday', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return ['weekday' => 'integer'];
    }

    /** @return BelongsTo<Cohort, $this> */
    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    public function startTime(): string
    {
        return substr($this->starts_at, 0, 5);
    }

    public function endTime(): string
    {
        return substr($this->ends_at, 0, 5);
    }
}
