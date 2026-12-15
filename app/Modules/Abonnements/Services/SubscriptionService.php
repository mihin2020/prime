<?php

declare(strict_types=1);

namespace App\Modules\Abonnements\Services;

use App\Core\Events\OrderPaid;
use App\Core\Events\OrderRefunded;
use App\Models\User;
use App\Modules\Abonnements\Enums\SubscriptionStatus;
use App\Modules\Abonnements\Models\Plan;
use App\Modules\Abonnements\Models\Subscription;
use App\Modules\Abonnements\Models\SubscriptionPayment;
use App\Modules\Abonnements\Notifications\RenewalDueNotification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/** Cycle de vie des abonnements : activation, reconduction, annulation, expiration, remboursement. */
class SubscriptionService
{
    /** Active ou prolonge l'abonnement pour chaque ligne « subscription » de la commande (idempotent). */
    public function activateFromOrder(OrderPaid $event): void
    {
        $user = User::query()->find($event->userId);
        if ($user === null) {
            return;
        }
        foreach ($event->items as $item) {
            if (($item['type'] ?? null) !== Plan::PURCHASABLE_TYPE || empty($item['order_item_id'])) {
                continue;
            }
            $plan = Plan::query()->where('ulid', $item['ulid'])->first();
            if ($plan === null) {
                Log::warning('Abonnements : formule introuvable pour une commande payée.', ['order' => $event->orderUlid, 'ulid' => $item['ulid']]);

                continue;
            }
            try {
                DB::transaction(fn () => $this->activate($user, $plan, $event, (int) $item['order_item_id']));
            } catch (UniqueConstraintViolationException) {
                // rejeu concurrent du même événement : déjà traité
            }
        }
    }

    private function activate(User $user, Plan $plan, OrderPaid $event, int $orderItemId): void
    {
        if (SubscriptionPayment::query()->where('order_item_id', $orderItemId)->exists()) {
            return;
        }
        $amount = $this->paidAmount($orderItemId);
        $now = now();
        $sub = Subscription::query()->where('user_id', $user->id)->where('plan_id', $plan->id)->whereNull('ended_at')
            ->where('status', '!=', SubscriptionStatus::Expired->value)->latest('id')->lockForUpdate()->first();

        if ($sub === null) {
            $trial = $amount === 0 && $plan->trialAvailableFor($user);
            $end = $trial ? $now->copy()->addDays($plan->trial_days) : $now->copy()->addMonthsNoOverflow($plan->period->months());
            $sub = Subscription::query()->create([
                'user_id' => $user->id, 'plan_id' => $plan->id,
                'status' => $trial ? SubscriptionStatus::Trialing : SubscriptionStatus::Active,
                'started_at' => $now, 'trial_ends_at' => $trial ? $end : null,
                'current_period_start' => $now, 'current_period_end' => $end, 'auto_renew' => true,
            ]);
            $kind = $trial ? 'trial' : 'initial';
        } else {
            // Reconduction (ou rachat anticipé) : la nouvelle période suit la précédente.
            $start = $sub->grantsAccess($now) ? $sub->current_period_end->copy() : $now;
            $sub->forceFill([
                'status' => SubscriptionStatus::Active,
                'current_period_start' => $start,
                'current_period_end' => $start->copy()->addMonthsNoOverflow($plan->period->months()),
                'auto_renew' => true, 'cancelled_at' => null, 'reminder_sent_at' => null,
            ])->save();
            $kind = 'renewal';
        }

        SubscriptionPayment::query()->create([
            'subscription_id' => $sub->id, 'order_id' => $event->orderId, 'order_ulid' => $event->orderUlid,
            'order_item_id' => $orderItemId, 'amount' => $amount ?? 0, 'kind' => $kind,
            'period_start' => $sub->current_period_start, 'period_end' => $sub->current_period_end,
        ]);
    }

    /** Remboursement : l'accès prend fin immédiatement. */
    public function refund(OrderRefunded $event): void
    {
        foreach ($event->items as $item) {
            if (($item['type'] ?? null) !== Plan::PURCHASABLE_TYPE || empty($item['order_item_id'])) {
                continue;
            }
            $payment = SubscriptionPayment::query()->where('order_item_id', $item['order_item_id'])->first();
            if ($payment === null || $payment->refunded_at !== null) {
                continue;
            }
            $payment->forceFill(['refunded_at' => now()])->save();
            $payment->subscription->forceFill(['status' => SubscriptionStatus::Expired, 'ended_at' => now(), 'auto_renew' => false])->save();
        }
    }

    /** Annulation à tout moment : l'accès court jusqu'à la fin de la période payée. */
    public function cancel(Subscription $subscription): void
    {
        if ($subscription->status === SubscriptionStatus::Expired || $subscription->status === SubscriptionStatus::Cancelled) {
            return;
        }
        $subscription->forceFill(['status' => SubscriptionStatus::Cancelled, 'auto_renew' => false, 'cancelled_at' => now()])->save();
    }

    /**
     * Reconduction quotidienne : abonnements échus -> « en retard » + ligne de panier + rappel ;
     * abonnements au-delà de la grâce (ou annulés échus) -> « expiré ».
     *
     * @return array{due: int, expired: int}
     */
    public function renewDue(?Carbon $now = null): array
    {
        $now ??= now();
        $due = 0;
        $expired = 0;

        Subscription::query()->with(['plan', 'user'])->whereNull('ended_at')
            ->whereIn('status', [SubscriptionStatus::Trialing->value, SubscriptionStatus::Active->value, SubscriptionStatus::PastDue->value, SubscriptionStatus::Cancelled->value])
            ->where('current_period_end', '<=', $now)
            ->each(function (Subscription $s) use ($now, &$due, &$expired): void {
                if (! $s->grantsAccess($now)) {
                    $s->forceFill(['status' => SubscriptionStatus::Expired])->save();
                    $expired++;

                    return;
                }
                if ($s->status === SubscriptionStatus::Cancelled) {
                    return; // annulé : accès jusqu'à la fin de période, pas de rappel
                }
                if ($s->status !== SubscriptionStatus::PastDue) {
                    $s->forceFill(['status' => SubscriptionStatus::PastDue])->save();
                }
                if ($s->auto_renew && $s->reminder_sent_at === null && $s->plan->isPurchasable($s->user)) {
                    $this->queueRenewalOrder($s);
                    $s->forceFill(['reminder_sent_at' => $now])->save();
                    $s->user->notify(new RenewalDueNotification($s));
                    $due++;
                }
            });

        return ['due' => $due, 'expired' => $expired];
    }

    /** Place la formule dans le panier de l'abonné (module Commerce) s'il existe ; sinon le rappel suffit. */
    private function queueRenewalOrder(Subscription $s): void
    {
        $cart = 'App\\Modules\\Commerce\\Models\\Cart';
        if (! class_exists($cart) || ! Schema::hasTable('carts')) {
            return;
        }
        try {
            $cart::query()->firstOrCreate(['user_id' => $s->user_id])->items()
                ->firstOrCreate(['purchasable_type' => Plan::PURCHASABLE_TYPE, 'purchasable_ulid' => $s->plan->ulid], ['quantity' => 1, 'source' => 'renouvellement']);
        } catch (\Throwable $e) {
            Log::warning('Abonnements : panier de renouvellement impossible.', ['subscription' => $s->ulid, 'erreur' => $e->getMessage()]);
        }
    }

    private function paidAmount(int $orderItemId): ?int
    {
        if (! Schema::hasTable('order_items')) {
            return null;
        }
        $value = DB::table('order_items')->where('id', $orderItemId)->value('total_amount');

        return $value === null ? null : (int) $value;
    }
}
