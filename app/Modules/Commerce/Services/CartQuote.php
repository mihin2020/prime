<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Services;

use App\Core\Contracts\Purchasable;
use App\Modules\Commerce\Models\Coupon;

/** Devis calculé côté serveur à partir des lignes du panier (ECO-03). */
final class CartQuote
{
    /**
     * @param  array<int, array{type: string, ulid: string, quantity: int, source: ?string, purchasable: ?Purchasable, title: string, url: ?string, unit_price: int, subtotal: int, discount: int, total: int, available: bool, reason: ?string}>  $lines
     */
    public function __construct(
        public readonly array $lines,
        public readonly int $subtotal,
        public readonly int $discount,
        public readonly ?Coupon $coupon,
        public readonly ?string $couponCode,
        public readonly ?string $couponError,
        public readonly int $taxRateBp,
        public readonly int $tax,
        public readonly int $total,
    ) {}

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }

    /** @return array<int, string> raisons des lignes non achetables */
    public function blockingReasons(): array
    {
        return collect($this->lines)->reject(fn ($l) => $l['available'])
            ->map(fn ($l) => $l['title'].' : '.$l['reason'])->values()->all();
    }

    /** Données envoyées au front (sans objet Purchasable). */
    public function toArray(): array
    {
        return [
            'lines' => collect($this->lines)->map(fn ($l) => collect($l)->except('purchasable')->all())->all(),
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'coupon' => $this->coupon ? ['code' => $this->coupon->code, 'label' => $this->coupon->valueLabel(), 'description' => $this->coupon->description] : null,
            'coupon_code' => $this->couponCode,
            'coupon_error' => $this->couponError,
            'tax_rate' => $this->taxRateBp / 100,
            'tax' => $this->tax,
            'total' => $this->total,
            'blocking' => $this->blockingReasons(),
        ];
    }
}
