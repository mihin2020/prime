<?php

declare(strict_types=1);

namespace App\Modules\Site\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Modules\Site\Enums\OrganizationType;
use App\Modules\Site\Enums\QuoteStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Demande de devis en 4 étapes (CRM-01) : organisation, besoins, contact,
 * créneau d'entretien de cadrage offert.
 *
 * @property string $reference
 * @property QuoteStatus $status
 */
class QuoteRequest extends Model
{
    use HasPublicUlid;

    protected $attributes = ['status' => 'new', 'source' => 'site', 'sites' => 1, 'meeting_mode' => 'online'];

    protected $fillable = [
        'organization_name', 'organization_type', 'location', 'participants', 'sites',
        'needs', 'formula_slug', 'items', 'objectives', 'calendar_constraints',
        'contact_name', 'contact_role', 'contact_phone', 'contact_email',
        'meeting_mode', 'meeting_at', 'consented_at', 'source',
    ];

    protected function casts(): array
    {
        return [
            'status' => QuoteStatus::class,
            'organization_type' => OrganizationType::class,
            'needs' => 'array',
            'items' => 'array',
            'participants' => 'integer',
            'sites' => 'integer',
            'meeting_at' => 'datetime',
            'consented_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (QuoteRequest $quote): void {
            $quote->reference ??= 'DEV-'.now()->format('Y').'-'.Str::upper(Str::random(6));
        });
    }
}
