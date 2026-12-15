<?php

declare(strict_types=1);

namespace App\Modules\Crm\Models;

use Illuminate\Database\Eloquent\Model;

/** Ligne de devis : quantité × prix unitaire HT, remise en pourcentage. */
class QuoteLine extends Model
{
    protected $table = 'crm_quote_lines';

    protected $fillable = ['quote_id', 'position', 'description', 'quantity', 'unit_price', 'discount_percent', 'total'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'unit_price' => 'integer', 'discount_percent' => 'integer', 'total' => 'integer'];
    }
}
