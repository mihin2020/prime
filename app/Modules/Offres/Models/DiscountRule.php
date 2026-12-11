<?php

declare(strict_types=1);

namespace App\Modules\Offres\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Modules\Offres\Enums\DiscountScope;
use App\Modules\Offres\Enums\DiscountType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Remise automatique sans code (CPN-05) : par volume (dès N établissements)
 * ou tarif de groupe (dès N participants), portée secteur ou formule.
 *
 * @property int $id
 * @property string $name
 * @property DiscountScope $scope
 * @property int|null $offer_sector_id
 * @property int|null $offer_formula_id
 * @property DiscountType $type
 * @property int $threshold
 * @property int $percent
 * @property bool $is_active
 */
class DiscountRule extends Model
{
    use HasPublicUlid;

    protected $table = 'offer_discount_rules';

    protected $fillable = ['name', 'scope', 'offer_sector_id', 'offer_formula_id', 'type', 'threshold', 'percent', 'is_active'];

    protected function casts(): array
    {
        return [
            'scope' => DiscountScope::class,
            'type' => DiscountType::class,
            'threshold' => 'integer',
            'percent' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class, 'offer_sector_id');
    }

    public function formula(): BelongsTo
    {
        return $this->belongsTo(Formula::class, 'offer_formula_id');
    }

    /** La règle s'applique-t-elle à ces quantités ? */
    public function matches(int $participants, int $establishments): bool
    {
        return match ($this->type) {
            DiscountType::Volume => $establishments >= $this->threshold,
            DiscountType::Group => $participants >= $this->threshold,
        };
    }

    /** « Remise de 10 % dès 3 établissements ». */
    public function describe(): string
    {
        return "Remise de {$this->percent} % ".$this->type->condition($this->threshold);
    }
}
