<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Models;

use App\Core\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property array<int, array<string, mixed>> $fields */
class Form extends Model
{
    use HasPublicUlid;

    protected $table = 'builder_forms';

    protected $fillable = ['name', 'fields', 'notify_email', 'submit_label', 'success_message', 'is_active'];

    protected function casts(): array
    {
        return ['fields' => 'array', 'is_active' => 'boolean'];
    }

    /** @return HasMany<FormSubmission, $this> */
    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class, 'builder_form_id');
    }
}
