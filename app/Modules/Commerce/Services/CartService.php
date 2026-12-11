<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Services;

use App\Models\User;
use App\Modules\Commerce\Models\Cart;
use App\Modules\Commerce\Models\CartItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Panier (ECO-01) : en session pour un visiteur, en base pour un utilisateur connecté.
 * Une ligne = (type, ulid, quantité, source) ; le prix n'est jamais stocké, il est recalculé (ECO-03).
 */
class CartService
{
    public const SESSION_ITEMS = 'commerce.cart.items';

    public const SESSION_COUPON = 'commerce.cart.coupon';

    public const MAX_QUANTITY = 100;

    /** @return array<int, array{type: string, ulid: string, quantity: int, source: ?string}> */
    public function lines(?User $user = null): array
    {
        $user ??= $this->user();
        if ($user === null) {
            return array_values($this->sessionItems());
        }

        $cart = $this->cartFor($user, false);

        return $cart === null ? [] : $cart->items()->orderBy('id')->get()
            ->map(fn (CartItem $i) => ['type' => $i->purchasable_type, 'ulid' => $i->purchasable_ulid, 'quantity' => $i->quantity, 'source' => $i->source])
            ->all();
    }

    /** Nombre de lignes, pour l'icône du panier (clé de conteneur « cart.count »). */
    public function count(): int
    {
        $user = $this->user();
        if ($user === null) {
            return count($this->sessionItems());
        }

        return (int) CartItem::query()->whereHas('cart', fn ($q) => $q->where('user_id', $user->id))->count();
    }

    public function add(string $type, string $ulid, int $quantity = 1, ?string $source = null): void
    {
        $quantity = $this->clamp($quantity);
        $user = $this->user();
        if ($user === null) {
            $items = $this->sessionItems();
            $key = $type.':'.$ulid;
            $items[$key] = [
                'type' => $type,
                'ulid' => $ulid,
                'quantity' => $this->clamp(($items[$key]['quantity'] ?? 0) + $quantity),
                'source' => $source ?? ($items[$key]['source'] ?? null),
            ];
            session()->put(self::SESSION_ITEMS, $items);

            return;
        }

        $cart = $this->cartFor($user);
        $item = $cart->items()->firstOrNew(['purchasable_type' => $type, 'purchasable_ulid' => $ulid]);
        $item->quantity = $this->clamp(($item->exists ? $item->quantity : 0) + $quantity);
        $item->source = $source ?? $item->source;
        $item->save();
    }

    public function update(string $type, string $ulid, int $quantity): void
    {
        $user = $this->user();
        if ($user === null) {
            $items = $this->sessionItems();
            if (isset($items[$type.':'.$ulid])) {
                $items[$type.':'.$ulid]['quantity'] = $this->clamp($quantity);
                session()->put(self::SESSION_ITEMS, $items);
            }

            return;
        }
        $this->cartFor($user)->items()->where(['purchasable_type' => $type, 'purchasable_ulid' => $ulid])
            ->update(['quantity' => $this->clamp($quantity)]);
    }

    public function remove(string $type, string $ulid, ?User $user = null): void
    {
        $user ??= $this->user();
        if ($user === null) {
            $items = $this->sessionItems();
            unset($items[$type.':'.$ulid]);
            session()->put(self::SESSION_ITEMS, $items);

            return;
        }
        $this->cartFor($user, false)?->items()->where(['purchasable_type' => $type, 'purchasable_ulid' => $ulid])->delete();
    }

    public function couponCode(?User $user = null): ?string
    {
        $user ??= $this->user();

        return $user === null ? session(self::SESSION_COUPON) : $this->cartFor($user, false)?->coupon_code;
    }

    public function setCoupon(?string $code): void
    {
        $code = $code === null || trim($code) === '' ? null : mb_strtoupper(trim($code));
        $user = $this->user();
        if ($user === null) {
            session()->put(self::SESSION_COUPON, $code);

            return;
        }
        $this->cartFor($user)->update(['coupon_code' => $code]);
    }

    /** Vide le panier d'un utilisateur (après paiement confirmé), ou seulement certaines lignes. */
    public function clearFor(User $user, ?array $lines = null): void
    {
        $cart = $this->cartFor($user, false);
        if ($cart === null) {
            return;
        }
        if ($lines === null) {
            $cart->items()->delete();
            $cart->update(['coupon_code' => null]);

            return;
        }
        foreach ($lines as $line) {
            $cart->items()->where(['purchasable_type' => $line['type'], 'purchasable_ulid' => $line['ulid']])->delete();
        }
        if (! $cart->items()->exists()) {
            $cart->update(['coupon_code' => null]);
        }
    }

    /** Fusionne le panier de session dans le panier en base à la connexion. */
    public function mergeSessionInto(User $user): void
    {
        $items = $this->sessionItems();
        $coupon = session(self::SESSION_COUPON);
        if ($items === [] && $coupon === null) {
            return;
        }

        DB::transaction(function () use ($user, $items, $coupon): void {
            $cart = $this->cartFor($user);
            foreach ($items as $line) {
                $item = $cart->items()->firstOrNew(['purchasable_type' => $line['type'], 'purchasable_ulid' => $line['ulid']]);
                // Fusion : on garde la plus grande quantité plutôt que de l'additionner (évite les doublons involontaires).
                $item->quantity = $this->clamp(max($item->exists ? $item->quantity : 0, (int) $line['quantity']));
                $item->source ??= $line['source'] ?? null;
                $item->save();
            }
            if ($coupon !== null) {
                $cart->update(['coupon_code' => $coupon]);
            }
        });

        session()->forget([self::SESSION_ITEMS, self::SESSION_COUPON]);
    }

    private function cartFor(User $user, bool $create = true): ?Cart
    {
        return $create
            ? Cart::query()->firstOrCreate(['user_id' => $user->id])
            : Cart::query()->where('user_id', $user->id)->first();
    }

    /** @return array<string, array{type: string, ulid: string, quantity: int, source: ?string}> */
    private function sessionItems(): array
    {
        if (! app()->bound('session') || ! request()->hasSession()) {
            return [];
        }

        return (array) session(self::SESSION_ITEMS, []);
    }

    private function user(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    private function clamp(int $quantity): int
    {
        return max(1, min(self::MAX_QUANTITY, $quantity));
    }
}
