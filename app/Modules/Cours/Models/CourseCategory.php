<?php

declare(strict_types=1);

namespace App\Modules\Cours\Models;

use App\Core\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catégorie de cours sur deux niveaux (LMS-REF-01).
 *
 * @property int $id
 * @property string $ulid
 * @property ?int $parent_id
 * @property string $name
 * @property string $slug
 * @property ?string $description
 * @property ?string $color
 * @property int $position
 * @property bool $is_active
 */
class CourseCategory extends Model
{
    use HasPublicUlid;

    protected $fillable = ['parent_id', 'name', 'slug', 'description', 'color', 'position', 'is_active'];

    protected function casts(): array
    {
        return ['position' => 'integer', 'is_active' => 'boolean'];
    }

    /** @return BelongsTo<CourseCategory, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<Course, $this> */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'category_id');
    }
}
