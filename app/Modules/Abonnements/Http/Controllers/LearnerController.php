<?php

declare(strict_types=1);

namespace App\Modules\Abonnements\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Abonnements\Models\Subscription;
use App\Modules\Abonnements\Models\SubscriptionPayment;
use App\Modules\Abonnements\Services\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Espace apprenant : état de l'abonnement, règlements et annulation. */
class LearnerController extends Controller
{
    public function show(Request $request): Response
    {
        $subs = Subscription::query()->where('user_id', $request->user()->id)->with('plan')->latest('id')->get();
        $payments = SubscriptionPayment::query()->whereIn('subscription_id', $subs->modelKeys())->latest('id')->get()->groupBy('subscription_id');

        return Inertia::render('Apprenant/Abonnement', [
            'subscriptions' => $subs->map(fn (Subscription $s) => [
                'ulid' => $s->ulid,
                'plan' => $s->plan->name,
                'period_label' => $s->plan->period->label(),
                'price' => $s->plan->price,
                'status' => $s->status->value,
                'status_label' => $s->status->label(),
                'status_tone' => $s->status->tone(),
                'has_access' => $s->grantsAccess(),
                'period_end' => $s->current_period_end->toIso8601String(),
                'access_until' => $s->accessUntil()->toIso8601String(),
                'trial_ends_at' => $s->trial_ends_at?->toIso8601String(),
                'auto_renew' => $s->auto_renew,
                'cancellable' => in_array($s->status->value, ['trialing', 'active', 'past_due'], true),
                'payments' => ($payments[$s->id] ?? collect())->map(fn (SubscriptionPayment $p) => [
                    'id' => $p->id, 'amount' => $p->amount, 'kind' => $p->kind, 'period_start' => $p->period_start->toIso8601String(),
                    'period_end' => $p->period_end->toIso8601String(), 'refunded' => $p->refunded_at !== null,
                ])->values(),
            ])->values(),
        ]);
    }

    public function cancel(Request $request, Subscription $subscription, SubscriptionService $service): RedirectResponse
    {
        abort_unless($subscription->user_id === $request->user()->id, 403);
        $service->cancel($subscription);

        return back()->with('success', 'Abonnement annulé : votre accès reste ouvert jusqu’à la fin de la période en cours.');
    }
}
