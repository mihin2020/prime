<?php

declare(strict_types=1);

namespace App\Modules\Crm\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Modules\Crm\Enums\QuoteStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Devis chiffré (CRM-05, CRM-06). Montants entiers en FCFA, taxe en points de base. */
class Quote extends Model
{
    use HasPublicUlid;

    protected $table = 'crm_quotes';

    protected $attributes = ['status' => 'draft'];

    protected $fillable = [
        'number', 'token', 'organization_id', 'opportunity_id', 'title', 'status', 'tax_rate_bp',
        'subtotal_amount', 'tax_amount', 'total_amount', 'valid_until', 'terms', 'sent_at',
        'decided_at', 'decided_by_name', 'decided_ip', 'refusal_reason', 'created_by',
    ];

    protected $hidden = ['token'];

    protected function casts(): array
    {
        return [
            'status' => QuoteStatus::class,
            'tax_rate_bp' => 'integer',
            'subtotal_amount' => 'integer',
            'tax_amount' => 'integer',
            'total_amount' => 'integer',
            'valid_until' => 'date',
            'sent_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }

    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(Opportunity::class, 'opportunity_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(QuoteLine::class, 'quote_id')->orderBy('position');
    }

    public function mission(): HasOne
    {
        return $this->hasOne(Mission::class, 'quote_id');
    }

    public function isExpired(): bool
    {
        return $this->valid_until->endOfDay()->isPast();
    }

    public function publicUrl(): string
    {
        return route('devis.client', ['token' => $this->token]);
    }
}
