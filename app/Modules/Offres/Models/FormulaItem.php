<?php

declare(strict_types=1);

namespace App\Modules\Offres\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Modules\Offres\Enums\FormulaItemKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Élément du catalogue placé dans une formule, inclus ou en option (OFF-03).
 *
 * @property int $id
 * @property string $ulid
 * @property int $offer_formula_id
 * @property int $offer_item_id
 * @property FormulaItemKind $kind
 * @property int|null $option_price
 * @property int $quantity
 * @property int $position
 * @property OfferItem $item
 */
class FormulaItem extends Model
{
    use HasPublicUlid;

    protected $table = 'offer_formula_items';

    protected $fillable = ['offer_item_id', 'kind', 'option_price', 'quantity', 'position'];

    protected function casts(): array
    {
        return [
            'kind' => FormulaItemKind::class,
            'option_price' => 'integer',
            'quantity' => 'integer',
            'position' => 'integer',
        ];
    }

    public function formula(): BelongsTo
    {
        return $this->belongsTo(Formula::class, 'offer_formula_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(OfferItem::class, 'offer_item_id')->withTrashed();
    }

    public function isOption(): bool
    {
        return $this->kind === FormulaItemKind::Option;
    }

    /** Prix unitaire retenu : prix de l'option, sinon prix de base de l'élément (null = sur devis). */
    public function unitPrice(): ?int
    {
        return $this->option_price ?? $this->item->base_price;
    }
}
