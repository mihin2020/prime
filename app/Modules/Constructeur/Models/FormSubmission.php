<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Models;

use Illuminate\Database\Eloquent\Model;

class FormSubmission extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'builder_form_submissions';

    protected $fillable = ['builder_form_id', 'data', 'ip_hash'];

    protected function casts(): array
    {
        return ['data' => 'array', 'created_at' => 'datetime'];
    }
}
