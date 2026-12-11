<?php

declare(strict_types=1);

namespace App\Modules\Offres\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Instantané de la composition et des prix d'une formule (OFF-09) : un devis
 * ou une commande référence la version en vigueur au moment de l'émission.
 *
 * @property int $version
 * @property array<string, mixed> $snapshot
 */
class FormulaVersion extends Model
{
    use HasPublicUlid;

    public const UPDATED_AT = null;

    protected $table = 'offer_formula_versions';

    protected $fillable = ['version', 'snapshot', 'checksum', 'created_by'];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'version' => 'integer',
        ];
    }

    public function formula(): BelongsTo
    {
        return $this->belongsTo(Formula::class, 'offer_formula_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
