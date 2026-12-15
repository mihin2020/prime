<?php

declare(strict_types=1);

namespace App\Modules\Metier\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Models\User;
use App\Modules\Metier\Enums\VisitStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MysteryVisit extends Model
{
    use HasPublicUlid;

    protected $table = 'mystery_visits';

    protected $fillable = ['grid_id', 'site_name', 'site_address', 'organization_id', 'mission_id', 'visit_date', 'evaluator_id', 'status', 'grid_snapshot', 'answers', 'general_comment', 'score_global', 'section_scores', 'submitted_at'];

    protected function casts(): array
    {
        return ['visit_date' => 'date', 'status' => VisitStatus::class, 'grid_snapshot' => 'array', 'answers' => 'array', 'section_scores' => 'array', 'score_global' => 'float', 'submitted_at' => 'datetime'];
    }

    public function grid(): BelongsTo
    {
        return $this->belongsTo(MysteryGrid::class, 'grid_id');
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(MysteryPhoto::class, 'visit_id');
    }
}
