<?php

declare(strict_types=1);

namespace App\Modules\Offres\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Core\Contracts\Purchasable;
use App\Models\User;
use App\Modules\Offres\Enums\FormulaItemKind;
use App\Modules\Offres\Enums\InstallmentPlan;
use App\Modules\Offres\Enums\PriceDisplay;
use App\Modules\Offres\Enums\PricingMode;
use App\Modules\Offres\Enums\PublishStatus;
use App\Modules\Offres\Support\PriceLabel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Route;

/**
 * Formule commerciale composée d'éléments du catalogue (OFF-03 à OFF-06).
 * Achetable en ligne uniquement si son prix est exact et forfaitaire ou par participant ;
 * sinon elle alimente une demande de devis.
 *
 * @property int $id
 * @property string $ulid
 * @property string $name
 * @property string $slug
 * @property PricingMode $pricing_mode
 * @property int|null $price
 * @property int|null $billable_days
 * @property PriceDisplay $price_display
 * @property bool $show_details
 * @property array<int, string>|null $installments
 * @property PublishStatus $status
 * @property bool $is_featured
 */
class Formula extends Model implements Purchasable
{
    use HasPublicUlid, SoftDeletes;

    public const PURCHASABLE_TYPE = 'formula';

    protected $table = 'offer_formulas';

    protected $fillable = [
        'name', 'slug', 'audience', 'duration', 'description', 'badge', 'position',
        'pricing_mode', 'price', 'billable_days', 'price_display', 'show_details',
        'installments', 'installments_note', 'conditions', 'status', 'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'pricing_mode' => PricingMode::class,
            'price_display' => PriceDisplay::class,
            'status' => PublishStatus::class,
            'installments' => 'array',
            'show_details' => 'boolean',
            'is_featured' => 'boolean',
            'price' => 'integer',
            'billable_days' => 'integer',
            'position' => 'integer',
        ];
    }

    public function sectors(): BelongsToMany
    {
        return $this->belongsToMany(Sector::class, 'offer_formula_sector', 'offer_formula_id', 'offer_sector_id');
    }

    public function formulaItems(): HasMany
    {
        return $this->hasMany(FormulaItem::class, 'offer_formula_id')->orderBy('position')->orderBy('id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(FormulaVersion::class, 'offer_formula_id')->orderByDesc('version');
    }

    public function discountRules(): HasMany
    {
        return $this->hasMany(DiscountRule::class, 'offer_formula_id');
    }

    /** @param  Builder<Formula>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PublishStatus::Published->value);
    }

    /** @param  Builder<Formula>  $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('name');
    }

    public function isQuoteOnly(): bool
    {
        return $this->pricing_mode === PricingMode::Quote
            || $this->price_display === PriceDisplay::Quote
            || ($this->price === null && $this->pricing_mode !== PricingMode::SumOfItems);
    }

    public function priceSuffix(): string
    {
        return match ($this->pricing_mode) {
            PricingMode::PerParticipant => ' / participant',
            PricingMode::PerDay => ' / jour',
            default => '',
        };
    }

    /** Prix affiché (« dès 350 000 FCFA ») ; la somme des éléments est calculée si aucun prix n'est saisi. */
    public function displayPrice(): ?int
    {
        if ($this->pricing_mode === PricingMode::SumOfItems && $this->price === null && $this->relationLoaded('formulaItems')) {
            return (int) $this->formulaItems
                ->filter(fn (FormulaItem $fi) => $fi->kind === FormulaItemKind::Included)
                ->sum(fn (FormulaItem $fi) => ($fi->item->base_price ?? 0) * $fi->quantity);
        }

        return $this->price;
    }

    public function priceLabel(): string
    {
        if ($this->isQuoteOnly()) {
            return 'Sur devis';
        }

        return PriceLabel::short($this->displayPrice(), $this->price_display, $this->priceSuffix());
    }

    /** @return array<int, string> libellés des échéanciers autorisés */
    public function installmentLabels(): array
    {
        return collect($this->installments ?? [])
            ->map(fn (string $v) => InstallmentPlan::tryFrom($v))
            ->filter()
            ->map(fn (InstallmentPlan $p) => $p === InstallmentPlan::Custom && $this->installments_note ? $this->installments_note : $p->label())
            ->values()
            ->all();
    }

    // --- Contrat Purchasable (module Commerce) ---

    public function purchasableTitle(): string
    {
        return 'Formule « '.$this->name.' »';
    }

    public function purchasablePrice(?User $buyer = null): int
    {
        return (int) ($this->price ?? 0);
    }

    public function isPurchasable(?User $buyer = null): bool
    {
        return $this->purchaseBlockReason($buyer) === null;
    }

    public function purchaseBlockReason(?User $buyer = null): ?string
    {
        if ($this->status !== PublishStatus::Published || $this->trashed()) {
            return 'Cette formule n’est pas disponible.';
        }
        $online = in_array($this->pricing_mode, [PricingMode::Flat, PricingMode::PerParticipant], true)
            && $this->price_display === PriceDisplay::Exact
            && $this->price !== null && $this->price > 0;

        return $online ? null : 'Sur devis';
    }

    public function purchasableType(): string
    {
        return self::PURCHASABLE_TYPE;
    }

    public function purchasableUrl(): ?string
    {
        return Route::has('offres.index') ? route('offres.index').'#formule-'.$this->slug : null;
    }
}
