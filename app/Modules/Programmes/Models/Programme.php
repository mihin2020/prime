<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Models\User;
use App\Modules\Programmes\Enums\ProgrammeStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Programme certifiant (COH-01) : contenu pédagogique commun à plusieurs cohortes.
 *
 * @property int $id
 * @property string $ulid
 * @property string $title
 * @property string $slug
 * @property ?int $price
 * @property ProgrammeStatus $status
 */
class Programme extends Model
{
    use HasPublicUlid, SoftDeletes;

    protected $fillable = [
        'title', 'slug', 'badge', 'color', 'subtitle', 'sectors', 'outcomes', 'weekly_content',
        'compliance', 'tools', 'prerequisites', 'visual_path', 'price', 'currency',
        'status', 'is_featured', 'position',
    ];

    protected function casts(): array
    {
        return [
            'sectors' => 'array',
            'outcomes' => 'array',
            'weekly_content' => 'array',
            'tools' => 'array',
            'price' => 'integer',
            'status' => ProgrammeStatus::class,
            'is_featured' => 'boolean',
            'position' => 'integer',
        ];
    }

    /** @return HasMany<Cohort, $this> */
    public function cohorts(): HasMany
    {
        return $this->hasMany(Cohort::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function instructors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'programme_instructor');
    }

    /** @param Builder<Programme> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', ProgrammeStatus::Published->value);
    }

    /** @param Builder<Programme> $query */
    public function scopeTaughtBy(Builder $query, User $user): void
    {
        $query->whereHas('instructors', fn (Builder $q) => $q->whereKey($user->getKey()));
    }

    public function isPublished(): bool
    {
        return $this->status === ProgrammeStatus::Published;
    }
}
