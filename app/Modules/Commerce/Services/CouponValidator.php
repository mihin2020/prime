<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Services;

use App\Models\User;
use App\Modules\Commerce\Models\Coupon;

/** Règles d'application d'un coupon (CPN-03). Renvoie un message d'erreur lisible, ou null. */
class CouponValidator
{
    public function find(?string $code): ?Coupon
    {
        if ($code === null || trim($code) === '') {
            return null;
        }

        return Coupon::query()->notArchived()->where('code', mb_strtoupper(trim($code)))->first();
    }

    public function check(Coupon $coupon, ?User $user, int $subtotal, int $eligibleSubtotal): ?string
    {
        if (! $coupon->is_active || $coupon->archived_at !== null) {
            return 'Ce code promo n’est pas actif.';
        }
        if ($coupon->starts_at !== null && $coupon->starts_at->isFuture()) {
            return 'Ce code promo n’est pas encore valable.';
        }
        if ($coupon->isExpired()) {
            return 'Ce code promo a expiré.';
        }
        if ($coupon->min_order_amount !== null && $subtotal < $coupon->min_order_amount) {
            return 'Ce code promo exige une commande minimale de '.number_format($coupon->min_order_amount, 0, ',', ' ').' FCFA.';
        }
        if ($eligibleSubtotal <= 0) {
            return 'Ce code promo ne s’applique à aucun article de votre panier.';
        }
        if ($coupon->max_uses_total !== null && $coupon->countedRedemptions()->count() >= $coupon->max_uses_total) {
            return 'Ce code promo a atteint son nombre maximal d’utilisations.';
        }
        if ($user !== null && $coupon->max_uses_per_user !== null
            && $coupon->countedRedemptions()->where('user_id', $user->id)->count() >= $coupon->max_uses_per_user) {
            return 'Vous avez déjà utilisé ce code promo le nombre de fois autorisé.';
        }

        return null;
    }

    public function discount(Coupon $coupon, int $eligibleSubtotal): int
    {
        $discount = $coupon->discount_type->value === 'percent'
            ? (int) round($eligibleSubtotal * min(100, $coupon->value) / 100)
            : $coupon->value;

        return max(0, min($eligibleSubtotal, $discount));
    }
}
