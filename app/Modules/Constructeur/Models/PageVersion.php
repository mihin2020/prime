<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PageVersion extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'builder_page_versions';

    protected $fillable = ['builder_page_id', 'number', 'title', 'note', 'blocks', 'user_id'];

    protected function casts(): array
    {
        return ['blocks' => 'array', 'created_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
