<?php

declare(strict_types=1);

namespace App\Modules\Metier\Models;

use App\Core\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;

class MysteryPhoto extends Model
{
    use HasPublicUlid;

    protected $table = 'mystery_photos';

    protected $fillable = ['visit_id', 'criterion_key', 'path', 'original_name'];

    protected function casts(): array
    {
        return [];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(MysteryVisit::class, 'visit_id');
    }
}
