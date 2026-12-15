<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Models;

use App\Core\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;

/**
 * Modèle enregistré : groupe de blocs réutilisable sur toutes les pages.
 *
 * @property array<int, array<string, mixed>> $blocks
 */
class Template extends Model
{
    use HasPublicUlid;

    protected $table = 'builder_templates';

    protected $fillable = ['name', 'blocks', 'user_id'];

    protected function casts(): array
    {
        return ['blocks' => 'array'];
    }
}
