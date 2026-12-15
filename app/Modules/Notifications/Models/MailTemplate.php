<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Models;

use Illuminate\Database\Eloquent\Model;

/** @property string $key @property string $name @property string $subject @property string $body @property bool $active */
class MailTemplate extends Model
{
    protected $fillable = ['key', 'name', 'subject', 'body', 'variables', 'active'];

    protected function casts(): array
    {
        return ['variables' => 'array', 'active' => 'boolean'];
    }
}
