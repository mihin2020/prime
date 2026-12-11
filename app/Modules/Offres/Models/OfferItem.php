<?php

declare(strict_types=1);

namespace App\Modules\Offres\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Modules\Offres\Enums\OfferItemType;
use App\Modules\Offres\Enums\OfferUnit;
use App\Modules\Offres\Enums\PriceDisplay;
use App\Modules\Offres\Enums\PublishStatus;
use App\Modules\Offres\Support\PriceLabel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stevebauman\Purify\Facades\Purify;

/**
 * Élément vendable du catalogue, réutilisable d'une formule à l'autre (OFF-02) :
 * service, formation, atelier, coaching, diagnostic, visite mystère…
 *
 * @property int $id
 * @property string $ulid
 * @property OfferItemType $type
 * @property string $title
 * @property string $slug
 * @property OfferUnit $unit
 * @property int $unit_quantity
 * @property int|null $base_price
 * @property PriceDisplay $price_display
 * @property PublishStatus $status
 */
class OfferItem extends Model
{
    use HasPublicUlid, SoftDeletes;

    protected $table = 'offer_items';

    protected $fillable = [
        'type', 'title', 'slug', 'summary', 'description', 'objective', 'contents', 'steps',
        'format', 'deliverable', 'audience', 'unit', 'unit_quantity', 'base_price', 'price_display',
        'faq', 'is_featured', 'status', 'position',
    ];

    protected function casts(): array
    {
        return [
            'type' => OfferItemType::class,
            'unit' => OfferUnit::class,
            'price_display' => PriceDisplay::class,
            'status' => PublishStatus::class,
            'contents' => 'array',
            'steps' => 'array',
            'faq' => 'array',
            'is_featured' => 'boolean',
            'base_price' => 'integer',
            'unit_quantity' => 'integer',
            'position' => 'integer',
        ];
    }

    /** Description enrichie : toujours filtrée par Purify à l'enregistrement (affichée en v-html). */
    protected function description(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value === null || trim($value) === '' ? null : Purify::clean($value),
        );
    }

    public function sectors(): BelongsToMany
    {
        return $this->belongsToMany(Sector::class, 'offer_item_sector', 'offer_item_id', 'offer_sector_id');
    }

    public function formulaItems(): HasMany
    {
        return $this->hasMany(FormulaItem::class, 'offer_item_id');
    }

    /** @param  Builder<OfferItem>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PublishStatus::Published->value);
    }

    /** @param  Builder<OfferItem>  $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('title');
    }

    public function unitSuffix(): string
    {
        return $this->unit->suffix($this->unit_quantity);
    }

    /** « À partir de 250 000 FCFA HT », « 300 000 FCFA HT / jour » ou « Sur devis ». */
    public function priceLabel(): string
    {
        return PriceLabel::long($this->base_price, $this->price_display, $this->unitSuffix());
    }

    public function isQuoteOnly(): bool
    {
        return $this->base_price === null || $this->price_display === PriceDisplay::Quote;
    }
}
