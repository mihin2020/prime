<?php

declare(strict_types=1);

namespace App\Modules\Site\Models;

use App\Core\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catégorie d'articles de blog (BLG-01).
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 */
class PostCategory extends Model
{
    use HasPublicUlid;

    protected $table = 'site_post_categories';

    protected $attributes = ['position' => 0];

    protected $fillable = ['name', 'slug', 'position'];

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }
}
