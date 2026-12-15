<?php

declare(strict_types=1);

namespace App\Modules\Metier\Models;

use App\Core\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;

class DiagnosticTemplate extends Model
{
    use HasPublicUlid;

    protected $table = 'diagnostic_templates';

    protected $fillable = ['name', 'sector', 'description', 'dimensions', 'open_questions', 'is_active'];

    protected function casts(): array
    {
        return ['dimensions' => 'array', 'open_questions' => 'array', 'is_active' => 'boolean'];
    }
}
