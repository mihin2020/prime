<?php

declare(strict_types=1);

namespace App\Modules\Offres\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Modules\Offres\Enums\PublishStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Secteur servi (mutuelles, protection sociale, pharmacies…) avec sa page publique (OFF-01).
 *
 * @property int $id
 * @property string $ulid
 * @property string $name
 * @property string $slug
 * @property PublishStatus $status
 */
class Sector extends Model
{
    use HasPublicUlid, SoftDeletes;

    protected $table = 'offer_sectors';

    protected $fillable = [
        'name', 'slug', 'description', 'icon', 'image', 'position', 'status', 'seo_title', 'seo_description',
    ];

    protected function casts(): array
    {
        return [
            'status' => PublishStatus::class,
            'position' => 'integer',
        ];
    }

    public function items(): BelongsToMany
    {
        return $this->belongsToMany(OfferItem::class, 'offer_item_sector', 'offer_sector_id', 'offer_item_id');
    }

    public function formulas(): BelongsToMany
    {
        return $this->belongsToMany(Formula::class, 'offer_formula_sector', 'offer_sector_id', 'offer_formula_id');
    }

    public function discountRules(): HasMany
    {
        return $this->hasMany(DiscountRule::class, 'offer_sector_id');
    }

    /** @param  Builder<Sector>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PublishStatus::Published->value);
    }

    /** @param  Builder<Sector>  $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('name');
    }
}
