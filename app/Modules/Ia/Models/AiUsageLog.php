<?php

declare(strict_types=1);

namespace App\Modules\Ia\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Une ligne par appel : métadonnées seulement, jamais le contenu des échanges. */
class AiUsageLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'feature', 'provider', 'input_tokens', 'output_tokens', 'cost_fcfa', 'status', 'error_code'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
