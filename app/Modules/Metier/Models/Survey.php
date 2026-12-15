<?php

declare(strict_types=1);

namespace App\Modules\Metier\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Modules\Metier\Enums\SurveyStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Survey extends Model
{
    use HasPublicUlid;

    protected $table = 'surveys';

    protected $fillable = ['title', 'description', 'anonymous', 'status', 'questions', 'before_survey_id', 'organization_id', 'mission_id'];

    protected function casts(): array
    {
        return ['anonymous' => 'boolean', 'questions' => 'array', 'status' => SurveyStatus::class];
    }

    public function before(): BelongsTo
    {
        return $this->belongsTo(Survey::class, 'before_survey_id');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(SurveyInvitation::class, 'survey_id');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(SurveyResponse::class, 'survey_id');
    }
}
