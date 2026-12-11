<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Services;

use App\Core\Events\OrderPaid;
use App\Models\User;
use App\Modules\Commerce\Enums\InstallmentStatus;
use App\Modules\Commerce\Enums\OrderStatus;
use App\Modules\Commerce\Enums\PaymentPlan;
use App\Modules\Commerce\Models\CouponRedemption;
use App\Modules\Commerce\Models\Installment;
use App\Modules\Commerce\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Passage en caisse (ECO-02) : commande, lignes figées, échéancier, puis premier paiement. */
class CheckoutService
{
    public function __construct(
        private readonly CartService $cart,
        private readonly PricingService $pricing,
        private readonly PaymentInitiator $initiator,
        private readonly CommerceSettings $settings,
    ) {}

    /** @return array<int, array{value: string, label: string}> échéanciers proposés pour un total */
    public function availablePlans(int $total): array
    {
        $plans = [PaymentPlan::Full];
        if ($total >= $this->settings->installmentMinAmount()) {
            $plans = [PaymentPlan::Full, PaymentPlan::Half, PaymentPlan::Three];
        }

        return array_map(fn (PaymentPlan $p) => [
            'value' => $p->value,
            'label' => $p->label(),
            'schedule' => $p->schedule($total, CarbonImmutable::today(), $this->settings->balanceDays(), $this->settings->stepDays()),
        ], $plans);
    }

    /**
     * @param  array{name: string, organization: ?string, ifu: ?string, address: string, city: string, country: string}  $billing
     * @return array{order: Order, redirect: string}
     */
    public function place(User $user, array $billing, string $method, ?string $phone, PaymentPlan $plan, ?string $couponCode): array
    {
        $quote = $this->pricing->quote($this->cart->lines($user), $user, $couponCode);
        if ($quote->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'Votre panier est vide.']);
        }
        if ($quote->blockingReasons() !== []) {
            throw ValidationException::withMessages(['cart' => 'Certains éléments ne peuvent plus être achetés : '.implode(' ; ', $quote->blockingReasons())]);
        }
        if ($quote->couponError !== null) {
            throw ValidationException::withMessages(['coupon' => $quote->couponError]);
        }
        if (! in_array($plan->value, array_column($this->availablePlans($quote->total), 'value'), true)) {
            throw ValidationException::withMessages(['payment_plan' => 'Cet échéancier n’est pas proposé pour ce montant.']);
        }

        $order = DB::transaction(function () use ($user, $billing, $method, $plan, $quote): Order {
            $order = Order::query()->create([
                'user_id' => $user->id,
                'status' => OrderStatus::Pending,
                'payment_plan' => $plan,
                'payment_method' => $quote->total > 0 ? $method : null,
                'currency' => 'XOF',
                'subtotal_amount' => $quote->subtotal,
                'discount_amount' => $quote->discount,
                'tax_rate_bp' => $quote->taxRateBp,
                'tax_amount' => $quote->tax,
                'total_amount' => $quote->total,
                'coupon_id' => $quote->coupon?->id,
                'coupon_code' => $quote->coupon?->code,
                'billing' => $billing,
                'terms_accepted_at' => now(),
            ]);
            foreach ($quote->lines as $line) {
                $order->items()->create([
                    'purchasable_type' => $line['type'],
                    'purchasable_ulid' => $line['ulid'],
                    'source' => $line['source'] ?? null,
                    'title' => mb_substr($line['title'], 0, 255),
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'subtotal_amount' => $line['subtotal'],
                    'discount_amount' => $line['discount'],
                    'total_amount' => $line['total'],
                ]);
            }
            if ($quote->coupon !== null) {
                CouponRedemption::query()->create([
                    'coupon_id' => $quote->coupon->id, 'user_id' => $user->id, 'order_id' => $order->id, 'discount_amount' => $quote->discount,
                ]);
            }
            if ($quote->total > 0) {
                foreach ($plan->schedule($quote->total, CarbonImmutable::today(), $this->settings->balanceDays(), $this->settings->stepDays()) as $row) {
                    $order->installments()->create([...$row, 'status' => InstallmentStatus::Pending]);
                }
            }

            return $order;
        });

        // Commande entièrement couverte par une remise : rien à encaisser, accès immédiat.
        if ($quote->total === 0) {
            $order->forceFill(['status' => OrderStatus::Paid, 'paid_at' => now()])->save();
            $order->load('items');
            $this->cart->clearFor($user, $order->eventItems());
            OrderPaid::dispatch($order->id, $order->ulid, $order->user_id, $order->eventItems(), false);

            return ['order' => $order, 'redirect' => route('apprenant.orders')];
        }

        $first = Installment::query()->where('order_id', $order->id)->orderBy('sequence')->firstOrFail();

        return ['order' => $order, 'redirect' => $this->initiator->start($first, $method, $phone)];
    }
}
