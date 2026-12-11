<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Core\Contracts\Purchasable;
use App\Models\User;
use App\Modules\Programmes\Enums\CohortStatus;
use App\Modules\Programmes\Enums\EnrollmentStatus;
use App\Modules\Programmes\Enums\FinalValidation;
use App\Modules\Programmes\Services\SlotFormatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Cohorte d'un programme (COH-02) : dates, créneaux, capacité, tarif, règles de certificat.
 * Élément vendable de type « cohort » pour le module Commerce.
 *
 * @property int $id
 * @property string $ulid
 * @property int $programme_id
 * @property string $name
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 * @property CohortStatus $status
 * @property ?int $capacity
 * @property ?int $price
 * @property ?array<int, string> $installment_plans
 * @property ?Carbon $enrollment_deadline
 * @property ?string $meeting_url
 * @property bool $allow_late_enrollment
 * @property ?int $recording_access_months
 * @property int $min_attendance_percent
 * @property FinalValidation $final_validation
 * @property ?int $final_min_score
 * @property string $short_code
 * @property-read Programme $programme
 */
class Cohort extends Model implements Purchasable
{
    use HasPublicUlid, SoftDeletes;

    public const PURCHASABLE_TYPE = 'cohort';

    protected $fillable = [
        'programme_id', 'name', 'starts_on', 'ends_on', 'status', 'capacity', 'price',
        'installment_plans', 'enrollment_deadline', 'meeting_url', 'allow_late_enrollment',
        'recording_access_months', 'min_attendance_percent', 'final_validation', 'final_min_score',
        'short_code',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'enrollment_deadline' => 'date',
            'status' => CohortStatus::class,
            'final_validation' => FinalValidation::class,
            'installment_plans' => 'array',
            'capacity' => 'integer',
            'price' => 'integer',
            'allow_late_enrollment' => 'boolean',
            'recording_access_months' => 'integer',
            'min_attendance_percent' => 'integer',
            'final_min_score' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Cohort $cohort): void {
            if (empty($cohort->short_code)) {
                $cohort->short_code = static::uniqueShortCode();
            }
        });
    }

    public static function uniqueShortCode(?string $base = null): string
    {
        $base = $base ? Str::slug($base) : strtolower(Str::random(8));
        $code = $base;
        $i = 2;
        while (static::withTrashed()->where('short_code', $code)->exists()) {
            $code = $base.'-'.$i++;
        }

        return $code;
    }

    /** @return BelongsTo<Programme, $this> */
    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    /** @return HasMany<CohortSlot, $this> */
    public function slots(): HasMany
    {
        return $this->hasMany(CohortSlot::class)->orderBy('weekday')->orderBy('starts_at');
    }

    /** @return HasMany<CohortSession, $this> */
    public function sessions(): HasMany
    {
        return $this->hasMany(CohortSession::class)->orderBy('starts_at');
    }

    /** @return HasMany<CohortExcludedDate, $this> */
    public function excludedDates(): HasMany
    {
        return $this->hasMany(CohortExcludedDate::class)->orderBy('date');
    }

    /** @return HasMany<CohortEnrollment, $this> */
    public function enrollments(): HasMany
    {
        return $this->hasMany(CohortEnrollment::class);
    }

    /** @param Builder<Cohort> $query */
    public function scopeWithSeatsTaken(Builder $query): void
    {
        $query->withCount(['enrollments as seats_taken' => fn (Builder $q) => $q->whereIn('status', [EnrollmentStatus::Active->value, EnrollmentStatus::Pending->value])]);
    }

    /** @param Builder<Cohort> $query */
    public function scopeVisibleToPublic(Builder $query): void
    {
        $query->whereIn('status', CohortStatus::publicValues())
            ->whereHas('programme', fn (Builder $q) => $q->published());
    }

    public function effectivePrice(): ?int
    {
        return $this->price ?? $this->programmeRelation()->price;
    }

    /** Places occupées (inscriptions actives ou en attente). */
    public function seatsTaken(): int
    {
        if (array_key_exists('seats_taken', $this->attributes)) {
            return (int) $this->attributes['seats_taken'];
        }

        return $this->enrollments()->whereIn('status', [EnrollmentStatus::Active->value, EnrollmentStatus::Pending->value])->count();
    }

    /** Places restantes, null si la capacité est illimitée. */
    public function seatsLeft(): ?int
    {
        return $this->capacity === null ? null : max(0, $this->capacity - $this->seatsTaken());
    }

    public function hasStarted(): bool
    {
        return $this->starts_on->lt(today());
    }

    public function slotsLabel(): string
    {
        $slots = $this->relationLoaded('slots') ? $this->slots : $this->slots()->get();

        return SlotFormatter::label($slots);
    }

    public function isEnrolled(User $user): bool
    {
        return $this->enrollments()->where('user_id', $user->getKey())
            ->whereIn('status', [EnrollmentStatus::Active->value, EnrollmentStatus::Pending->value])->exists();
    }

    public function isTaughtBy(User $user): bool
    {
        return $this->programmeRelation()->instructors()->whereKey($user->getKey())->exists();
    }

    /** Date de fin d'accès aux enregistrements (null = illimité). */
    public function recordingAccessUntil(): ?Carbon
    {
        return $this->recording_access_months === null ? null : $this->ends_on->copy()->addMonthsNoOverflow($this->recording_access_months)->endOfDay();
    }

    private function programmeRelation(): Programme
    {
        $this->loadMissing('programme');

        return $this->programme;
    }

    // ---- Purchasable -------------------------------------------------------

    public function purchasableTitle(): string
    {
        return 'Certificat « '.$this->programmeRelation()->title.' » · '.$this->name;
    }

    public function purchasablePrice(?User $buyer = null): int
    {
        return (int) ($this->effectivePrice() ?? 0);
    }

    public function isPurchasable(?User $buyer = null): bool
    {
        return $this->purchaseBlockReason($buyer) === null;
    }

    public function purchaseBlockReason(?User $buyer = null): ?string
    {
        if ($this->trashed() || ! $this->programmeRelation()->isPublished()) {
            return 'Ce programme n’est pas disponible.';
        }
        if ($this->status !== CohortStatus::Open) {
            return match ($this->status) {
                CohortStatus::Full => 'Cette cohorte est complète.',
                CohortStatus::Completed => 'Cette cohorte est terminée.',
                default => 'Les inscriptions à cette cohorte ne sont pas ouvertes.',
            };
        }
        if ($this->enrollment_deadline !== null && $this->enrollment_deadline->copy()->endOfDay()->isPast()) {
            return 'La date limite d’inscription est dépassée.';
        }
        if ($this->hasStarted() && ! $this->allow_late_enrollment) {
            return 'Cette cohorte a déjà démarré.';
        }
        if ($this->effectivePrice() === null) {
            return 'Le tarif de cette cohorte sera communiqué prochainement.';
        }
        if ($this->capacity !== null && $this->seatsLeft() <= 0) {
            return 'Il n’y a plus de place dans cette cohorte.';
        }
        if ($buyer !== null && $this->isEnrolled($buyer)) {
            return 'Vous êtes déjà inscrit(e) à cette cohorte.';
        }

        return null;
    }

    public function purchasableType(): string
    {
        return self::PURCHASABLE_TYPE;
    }

    public function purchasableUrl(): ?string
    {
        return route('programmes.show', ['programme' => $this->programmeRelation()->slug, 'cohorte' => $this->ulid]);
    }
}
