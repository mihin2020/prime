<?php

declare(strict_types=1);

namespace App\Modules\Site\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Modules\Site\Enums\NewsletterStatus;
use Illuminate\Database\Eloquent\Model;

/**
 * Abonné à la lettre d'information, confirmé par double opt-in (SV-COM-09, PRIV-02).
 *
 * @property string $email
 * @property NewsletterStatus $status
 */
class NewsletterSubscriber extends Model
{
    use HasPublicUlid;

    protected $attributes = ['status' => 'pending'];

    protected $fillable = ['email', 'consented_at'];

    protected function casts(): array
    {
        return [
            'status' => NewsletterStatus::class,
            'consented_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }
}
