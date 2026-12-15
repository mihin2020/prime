<?php

declare(strict_types=1);

namespace App\Modules\Crm\Models;

use App\Core\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Personne à contacter dans une organisation cliente. */
class Contact extends Model
{
    use HasPublicUlid;

    protected $table = 'crm_contacts';

    protected $fillable = ['organization_id', 'name', 'role', 'phone', 'email', 'is_primary'];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }
}
