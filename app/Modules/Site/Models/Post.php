<?php

declare(strict_types=1);

namespace App\Modules\Site\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Models\User;
use App\Modules\Site\Enums\PostStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Stevebauman\Purify\Facades\Purify;

/**
 * Article de blog (BLG-01). Le corps est purifié à l'enregistrement :
 * il peut ensuite être affiché tel quel côté Vue.
 *
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string $body
 * @property PostStatus $status
 * @property Carbon|null $published_at
 */
class Post extends Model
{
    use HasPublicUlid, SoftDeletes;

    protected $table = 'site_posts';

    protected $attributes = ['status' => 'draft', 'reading_minutes' => 1, 'is_featured' => false];

    protected $fillable = [
        'post_category_id', 'title', 'slug', 'excerpt', 'body', 'tags', 'status',
        'published_at', 'is_featured', 'seo_title', 'seo_description', 'cta_label', 'cta_url',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'status' => PostStatus::class,
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Post $post): void {
            // Temps de lecture : environ 200 mots par minute.
            $words = str_word_count(strip_tags((string) $post->body));
            $post->reading_minutes = max(1, (int) ceil($words / 200));
        });
    }

    protected function body(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => Purify::clean((string) $value));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PostCategory::class, 'post_category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** Articles visibles publiquement (publiés et dont la date est passée). */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PostStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function isPublic(): bool
    {
        return $this->status === PostStatus::Published && $this->published_at !== null && $this->published_at->isPast();
    }
}
