<?php

declare(strict_types=1);

namespace App\Modules\Crm\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Échange consigné sur une opportunité (appel, e-mail, WhatsApp, rendez-vous, note). */
class Interaction extends Model
{
    public const KINDS = ['note' => 'Note', 'call' => 'Appel', 'email' => 'E-mail', 'whatsapp' => 'WhatsApp', 'meeting' => 'Rendez-vous'];

    protected $table = 'crm_interactions';

    protected $fillable = ['opportunity_id', 'user_id', 'kind', 'body', 'occurred_at'];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
