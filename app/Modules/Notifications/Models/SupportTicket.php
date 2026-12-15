<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportTicket extends Model
{
    use HasPublicUlid;

    public const STATUSES = ['open' => 'Ouvert', 'in_progress' => 'En cours', 'resolved' => 'Résolu', 'closed' => 'Fermé'];

    public const CATEGORIES = ['access' => 'Accès au compte', 'payment' => 'Paiement', 'course' => 'Cours ou séance', 'certificate' => 'Certificat', 'other' => 'Autre'];

    public const PRIORITIES = ['low' => 'Basse', 'normal' => 'Normale', 'high' => 'Haute'];

    protected $fillable = ['user_id', 'assigned_to', 'subject', 'category', 'status', 'priority'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SupportMessage::class)->orderBy('id');
    }
}
