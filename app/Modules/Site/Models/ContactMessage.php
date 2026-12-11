<?php

declare(strict_types=1);

namespace App\Modules\Site\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Modules\Site\Enums\ContactStatus;
use Illuminate\Database\Eloquent\Model;

/**
 * Message envoyé depuis la page Contact.
 *
 * @property ContactStatus $status
 */
class ContactMessage extends Model
{
    use HasPublicUlid;

    protected $attributes = ['status' => 'new'];

    protected $fillable = ['name', 'email', 'phone', 'subject', 'message', 'consented_at'];

    protected function casts(): array
    {
        return [
            'status' => ContactStatus::class,
            'consented_at' => 'datetime',
            'handled_at' => 'datetime',
        ];
    }
}
