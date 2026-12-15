<?php

declare(strict_types=1);

namespace App\Modules\Metier\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Modules\Metier\Enums\DiagnosticStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Diagnostic extends Model
{
    use HasPublicUlid;

    protected $table = 'diagnostics';

    protected $fillable = ['template_id', 'title', 'client_name', 'organization_id', 'mission_id', 'status', 'template_snapshot', 'recommendations', 'completed_at', 'created_by'];

    protected function casts(): array
    {
        return ['status' => DiagnosticStatus::class, 'template_snapshot' => 'array', 'recommendations' => 'array', 'completed_at' => 'datetime'];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(DiagnosticTemplate::class, 'template_id');
    }

    public function evaluators(): HasMany
    {
        return $this->hasMany(DiagnosticEvaluator::class, 'diagnostic_id');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(DiagnosticResponse::class, 'diagnostic_id');
    }
}
