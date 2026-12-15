<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Models\User;
use App\Modules\Constructeur\Enums\PageStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Page du constructeur. `blocks` = contenu en ligne ; `draft_blocks` = copie de travail
 * (enregistrement automatique) qui n'est mise en ligne que par la publication.
 *
 * @property array<int, array<string, mixed>> $blocks
 * @property array<int, array<string, mixed>>|null $draft_blocks
 */
class Page extends Model
{
    use HasPublicUlid;

    protected $table = 'builder_pages';

    protected $fillable = ['title', 'slug', 'system_key', 'status', 'blocks', 'draft_blocks', 'seo_title', 'seo_description', 'seo_image', 'publish_at', 'published_at', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return [
            'status' => PageStatus::class,
            'blocks' => 'array',
            'draft_blocks' => 'array',
            'publish_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    /** Publiée, ou programmée dont l'heure est passée. */
    public function scopePublic(Builder $query): void
    {
        $query->where(fn ($q) => $q->where('status', PageStatus::Published)
            ->orWhere(fn ($s) => $s->where('status', PageStatus::Scheduled)->where('publish_at', '<=', now())));
    }

    /** Pages créées librement (hors pages existantes du site). */
    public function scopeFree(Builder $query): void
    {
        $query->whereNull('system_key');
    }

    public function isPublic(): bool
    {
        return $this->status === PageStatus::Published
            || ($this->status === PageStatus::Scheduled && $this->publish_at !== null && $this->publish_at->isPast());
    }

    /** @return array<int, array<string, mixed>> */
    public function workingBlocks(): array
    {
        return $this->draft_blocks ?? $this->blocks;
    }

    /** @return HasMany<PageVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(PageVersion::class, 'builder_page_id')->orderByDesc('number');
    }

    /** @return BelongsTo<User, $this> */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
