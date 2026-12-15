<?php

declare(strict_types=1);

namespace App\Modules\Metier\Models;

use App\Core\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SurveyInvitation extends Model
{
    use HasPublicUlid;

    protected $table = 'survey_invitations';

    protected $fillable = ['survey_id', 'label', 'used_at'];

    protected function casts(): array
    {
        return ['used_at' => 'datetime'];
    }

    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class, 'survey_id');
    }
}
