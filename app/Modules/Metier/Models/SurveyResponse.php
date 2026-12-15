<?php

declare(strict_types=1);

namespace App\Modules\Metier\Models;

use Illuminate\Database\Eloquent\Model;

class SurveyResponse extends Model
{
    protected $table = 'survey_responses';

    protected $fillable = ['survey_id', 'invitation_id', 'respondent', 'answers'];

    protected function casts(): array
    {
        return ['answers' => 'array'];
    }
}
