<?php

declare(strict_types=1);

namespace App\Modules\Metier\Models;

use Illuminate\Database\Eloquent\Model;

class CoachingParticipant extends Model
{
    protected $table = 'coaching_participants';

    protected $fillable = ['program_id', 'user_id', 'name', 'email'];

    protected function casts(): array
    {
        return [];
    }
}
