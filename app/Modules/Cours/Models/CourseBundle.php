<?php

declare(strict_types=1);

namespace App\Modules\Cours\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Core\Contracts\Purchasable;
use App\Models\User;
use App\Modules\Cours\Enums\BundleStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Pack de cours à prix réduit (CDC §8.4). Élément vendable de type « course_bundle » :
 * l'achat inscrit l'acheteur à chacun des cours du pack.
 *
 * @property int $id
 * @property string $ulid
 * @property string $title
 * @property string $slug
 * @property ?string $description
 * @property int $price
 * @property BundleStatus $status
 */
class CourseBundle extends Model implements Purchasable
{
    use HasPublicUlid, SoftDeletes;

    public const PURCHASABLE_TYPE = 'course_bundle';

    protected $fillable = ['title', 'slug', 'description', 'price', 'status'];

    protected function casts(): array
    {
        return ['price' => 'integer', 'status' => BundleStatus::class];
    }

    /** @return BelongsToMany<Course, $this> */
    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_bundle_course', 'bundle_id', 'course_id');
    }

    public function isPublished(): bool
    {
        return $this->status === BundleStatus::Published;
    }

    public function purchasableTitle(): string
    {
        return 'Pack : '.$this->title;
    }

    public function purchasablePrice(?User $buyer = null): int
    {
        return (int) $this->price;
    }

    public function isPurchasable(?User $buyer = null): bool
    {
        return $this->purchaseBlockReason($buyer) === null;
    }

    public function purchaseBlockReason(?User $buyer = null): ?string
    {
        if ($this->trashed() || ! $this->isPublished()) {
            return 'Ce pack n’est pas disponible à la vente.';
        }
        if ($this->price <= 0 || ! $this->courses()->published()->exists()) {
            return 'Ce pack ne contient aucun cours disponible.';
        }

        return null;
    }

    public function purchasableType(): string
    {
        return self::PURCHASABLE_TYPE;
    }

    public function purchasableUrl(): ?string
    {
        return route('cours.bundles.show', $this->slug);
    }
}
