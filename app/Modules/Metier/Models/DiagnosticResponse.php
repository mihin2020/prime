<?php

declare(strict_types=1);

namespace App\Modules\Metier\Models;

use Illuminate\Database\Eloquent\Model;

class DiagnosticResponse extends Model
{
    protected $table = 'diagnostic_responses';

    protected $fillable = ['diagnostic_id', 'kind', 'scores', 'answers'];

    protected function casts(): array
    {
        return ['scores' => 'array', 'answers' => 'array'];
    }
}
