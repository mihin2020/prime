<?php

declare(strict_types=1);

namespace Tests\Feature\Commerce\Fixtures;

use App\Core\Concerns\HasPublicUlid;
use App\Core\Contracts\Purchasable;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Élément vendable factice pour les tests du module Commerce (table temporaire). */
class FakeProduct extends Model implements Purchasable
{
    use HasPublicUlid;

    public const TYPE = 'fake';

    protected $table = 'commerce_fake_products';

    protected $fillable = ['title', 'price', 'purchasable'];

    protected function casts(): array
    {
        return ['price' => 'integer', 'purchasable' => 'boolean'];
    }

    public function purchasableTitle(): string
    {
        return $this->title;
    }

    public function purchasablePrice(?User $buyer = null): int
    {
        return $this->price;
    }

    public function isPurchasable(?User $buyer = null): bool
    {
        return $this->purchasable;
    }

    public function purchaseBlockReason(?User $buyer = null): ?string
    {
        return $this->purchasable ? null : 'Inscriptions closes.';
    }

    public function purchasableType(): string
    {
        return self::TYPE;
    }

    public function purchasableUrl(): ?string
    {
        return null;
    }
}
