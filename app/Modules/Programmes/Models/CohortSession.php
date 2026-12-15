<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Modules\Programmes\Enums\SessionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Séance en direct générée à partir des créneaux (heures en UTC = GMT).
 *
 * @property int $id
 * @property string $ulid
 * @property int $cohort_id
 * @property int $number
 * @property ?string $title
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property ?Carbon $original_starts_at
 * @property SessionStatus $status
 * @property ?string $meeting_url
 * @property ?string $recording_url
 * @property-read Cohort $cohort
 */
class CohortSession extends Model
{
    use HasPublicUlid;

    /** Le lien de réunion s'affiche aux inscrits 15 minutes avant le début (COH-05). */
    public const JOIN_OPENS_MINUTES_BEFORE = 15;

    protected $fillable = [
        'cohort_id', 'number', 'title', 'starts_at', 'ends_at', 'original_starts_at',
        'status', 'meeting_url', 'recording_url',
    ];

    /** Une cohorte à la corbeille masque ses séances partout ; sa restauration les fait réapparaître. */
    protected static function booted(): void
    {
        static::addGlobalScope('cohort_not_trashed', fn (Builder $q) => $q->whereHas('cohort'));
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'original_starts_at' => 'datetime',
            'status' => SessionStatus::class,
            'number' => 'integer',
        ];
    }

    /** @return BelongsTo<Cohort, $this> */
    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    /** @return HasMany<CohortAttendance, $this> */
    public function attendances(): HasMany
    {
        return $this->hasMany(CohortAttendance::class);
    }

    /** Séances qui comptent pour la présence (non annulées). @param Builder<CohortSession> $query */
    public function scopeCounted(Builder $query): void
    {
        $query->where('status', '!=', SessionStatus::Cancelled->value);
    }

    /** Lien effectif : lien propre à la séance, sinon lien par défaut de la cohorte. */
    public function effectiveMeetingUrl(): ?string
    {
        if ($this->meeting_url) {
            return $this->meeting_url;
        }
        $this->loadMissing('cohort');

        return $this->cohort->meeting_url;
    }

    /** Fenêtre d'accès au lien : de 15 min avant le début jusqu'à la fin de la séance. */
    public function isJoinable(?Carbon $now = null): bool
    {
        $now ??= now();
        if ($this->status === SessionStatus::Cancelled || $this->status === SessionStatus::Completed) {
            return false;
        }

        return $now->greaterThanOrEqualTo($this->starts_at->copy()->subMinutes(self::JOIN_OPENS_MINUTES_BEFORE))
            && $now->lessThanOrEqualTo($this->ends_at);
    }
}
