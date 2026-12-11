<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Services;

use App\Core\Contracts\PurchasableResolver;
use App\Models\User;

/**
 * Calcul du panier et de la commande, toujours côté serveur (ECO-03) :
 * prix unitaire relu sur l'élément, remise du coupon, taxe paramétrable.
 */
class PricingService
{
    public function __construct(
        private readonly PurchasableResolver $resolver,
        private readonly CouponValidator $coupons,
        private readonly CommerceSettings $settings,
    ) {}

    /** @param  array<int, array{type: string, ulid: string, quantity: int, source?: ?string}>  $rawLines */
    public function quote(array $rawLines, ?User $buyer, ?string $couponCode): CartQuote
    {
        $lines = [];
        foreach ($rawLines as $raw) {
            $item = $this->resolver->has($raw['type']) ? $this->resolver->find($raw['type'], $raw['ulid']) : null;
            $quantity = max(1, (int) $raw['quantity']);
            if ($item === null) {
                $lines[] = [
                    'type' => $raw['type'], 'ulid' => $raw['ulid'], 'quantity' => $quantity, 'source' => $raw['source'] ?? null,
                    'purchasable' => null, 'title' => 'Élément indisponible', 'url' => null,
                    'unit_price' => 0, 'subtotal' => 0, 'discount' => 0, 'total' => 0,
                    'available' => false, 'reason' => 'Cet élément n’existe plus ou n’est plus proposé.',
                ];

                continue;
            }
            $available = $item->isPurchasable($buyer);
            $unit = max(0, $item->purchasablePrice($buyer));
            $lines[] = [
                'type' => $raw['type'], 'ulid' => $raw['ulid'], 'quantity' => $quantity, 'source' => $raw['source'] ?? null,
                'purchasable' => $item, 'title' => $item->purchasableTitle(), 'url' => $item->purchasableUrl(),
                'unit_price' => $unit, 'subtotal' => $unit * $quantity, 'discount' => 0, 'total' => $unit * $quantity,
                'available' => $available,
                'reason' => $available ? null : ($item->purchaseBlockReason($buyer) ?? 'Cet élément ne peut pas être acheté actuellement.'),
            ];
        }

        $subtotal = (int) collect($lines)->where('available', true)->sum('subtotal');

        $coupon = null;
        $couponError = null;
        $discount = 0;
        $code = $couponCode !== null && trim($couponCode) !== '' ? mb_strtoupper(trim($couponCode)) : null;
        if ($code !== null) {
            $found = $this->coupons->find($code);
            if ($found === null) {
                $couponError = 'Ce code promo est inconnu.';
            } else {
                $eligible = (int) collect($lines)->filter(fn ($l) => $l['available'] && $found->appliesToType($l['type']))->sum('subtotal');
                $couponError = $this->coupons->check($found, $buyer, $subtotal, $eligible);
                if ($couponError === null) {
                    $coupon = $found;
                    $discount = $this->coupons->discount($found, $eligible);
                    $lines = $this->spread($lines, $discount, fn ($l) => $l['available'] && $found->appliesToType($l['type']));
                }
            }
        }

        $rate = $this->settings->taxRateBp();
        $net = $subtotal - $discount;
        $tax = (int) round($net * $rate / 10000);

        return new CartQuote($lines, $subtotal, $discount, $coupon, $code, $couponError, $rate, $tax, $net + $tax);
    }

    /** Répartit la remise sur les lignes éligibles au prorata (méthode du plus fort reste). */
    private function spread(array $lines, int $discount, callable $eligible): array
    {
        $keys = array_keys(array_filter($lines, $eligible));
        $base = array_sum(array_map(fn ($k) => $lines[$k]['subtotal'], $keys));
        if ($base <= 0 || $discount <= 0) {
            return $lines;
        }
        $given = 0;
        $remainders = [];
        foreach ($keys as $k) {
            $exact = $discount * $lines[$k]['subtotal'] / $base;
            $part = (int) floor($exact);
            $lines[$k]['discount'] = $part;
            $remainders[$k] = $exact - $part;
            $given += $part;
        }
        arsort($remainders);
        foreach (array_keys($remainders) as $k) {
            if ($given >= $discount) {
                break;
            }
            $lines[$k]['discount']++;
            $given++;
        }
        foreach ($keys as $k) {
            $lines[$k]['total'] = $lines[$k]['subtotal'] - $lines[$k]['discount'];
        }

        return $lines;
    }
}
