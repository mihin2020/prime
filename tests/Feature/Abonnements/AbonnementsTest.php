<?php

use App\Core\Contracts\PurchasableResolver;
use App\Core\Events\OrderPaid;
use App\Core\Events\OrderRefunded;
use App\Core\Modules\ModuleRegistry;
use App\Modules\Abonnements\Enums\PlanPeriod;
use App\Modules\Abonnements\Enums\PlanStatus;
use App\Modules\Abonnements\Models\Plan;
use App\Modules\Abonnements\Models\Subscription;
use App\Modules\Abonnements\Notifications\RenewalDueNotification;
use App\Modules\Abonnements\Services\SubscriptionAccess;
use App\Modules\Abonnements\Services\SubscriptionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;

const COURSE_ULID = '01COURSE00000000000000000A';

function planFixture(array $attrs = []): Plan
{
    static $n = 0;
    $n++;
    $plan = Plan::query()->create([
        'name' => 'Accès Académie '.$n, 'slug' => 'acces-academie-'.$n, 'price' => 15000, 'period' => PlanPeriod::Monthly,
        'trial_days' => 0, 'status' => PlanStatus::Active, ...$attrs,
    ]);
    $plan->syncCourses([COURSE_ULID]);

    return $plan;
}

function pay(Plan $plan, $user, int $orderItemId, int $orderId = 1): void
{
    event(new OrderPaid($orderId, '01ORDER'.str_pad((string) $orderId, 19, '0'), $user->id, [
        ['type' => 'subscription', 'ulid' => $plan->ulid, 'quantity' => 1, 'order_item_id' => $orderItemId],
    ]));
}

it('active l’abonnement sur OrderPaid de façon idempotente', function () {
    $plan = planFixture();
    $user = userWithRole('student');

    pay($plan, $user, 11);
    pay($plan, $user, 11);

    $subs = Subscription::query()->where('user_id', $user->id)->get();
    expect($subs)->toHaveCount(1)
        ->and($subs->first()->status->value)->toBe('active')
        ->and($subs->first()->current_period_end->isSameDay(now()->addMonthNoOverflow()))->toBeTrue()
        ->and($subs->first()->payments)->toHaveCount(1);
});

it('donne l’accès pendant la période puis le refuse après l’expiration et la grâce', function () {
    $plan = planFixture();
    $user = userWithRole('student');
    pay($plan, $user, 12);
    $access = app(SubscriptionAccess::class);

    expect($access->grants($user, COURSE_ULID))->toBeTrue()
        ->and($access->grants($user, '01OTHERCOURSE00000000000Z'))->toBeFalse();

    $sub = Subscription::query()->first();
    $sub->update(['current_period_end' => now()->subDays(2)]); // dans la grâce de 3 jours
    expect($access->grants($user, COURSE_ULID))->toBeTrue();

    $sub->update(['current_period_end' => now()->subDays(4)]);
    expect($access->grants($user->fresh(), COURSE_ULID))->toBeFalse();
});

it('conserve l’accès jusqu’à la fin de période après annulation, sans grâce', function () {
    $plan = planFixture();
    $user = userWithRole('student');
    pay($plan, $user, 13);
    $sub = Subscription::query()->first();

    $this->actingAs($user)->post(route('apprenant.subscription.cancel', $sub))->assertRedirect();

    $sub->refresh();
    expect($sub->status->value)->toBe('cancelled')->and($sub->auto_renew)->toBeFalse()
        ->and(app(SubscriptionAccess::class)->grants($user, COURSE_ULID))->toBeTrue();

    $sub->update(['current_period_end' => now()->subHour()]);
    expect(app(SubscriptionAccess::class)->grants($user, COURSE_ULID))->toBeFalse();
});

it('refuse l’annulation de l’abonnement d’un autre utilisateur', function () {
    $plan = planFixture();
    $owner = userWithRole('student');
    pay($plan, $owner, 14);

    $this->actingAs(userWithRole('student'))->post(route('apprenant.subscription.cancel', Subscription::query()->first()))->assertForbidden();
    expect(Subscription::query()->first()->status->value)->toBe('active');
});

it('ne rend pas achetable une formule inactive', function () {
    $draft = planFixture(['status' => PlanStatus::Draft]);
    $user = userWithRole('student');

    expect($draft->isPurchasable($user))->toBeFalse()->and($draft->purchaseBlockReason($user))->not->toBeNull()
        ->and(app(PurchasableResolver::class)->find('subscription', $draft->ulid))->toBeInstanceOf(Plan::class)
        ->and(planFixture()->isPurchasable($user))->toBeTrue();
});

it('bloque un double achat tant que la période est loin de son terme', function () {
    $plan = planFixture();
    $user = userWithRole('student');
    pay($plan, $user, 15);

    expect($plan->isPurchasable($user))->toBeFalse();
    Subscription::query()->first()->update(['current_period_end' => now()->addDays(3)]);
    expect($plan->isPurchasable($user))->toBeTrue();
});

it('reconduit : échu -> en retard + rappel, puis expiré après la grâce, et le paiement prolonge', function () {
    Notification::fake();
    $plan = planFixture();
    $user = userWithRole('student');
    pay($plan, $user, 16, 1);
    $sub = Subscription::query()->first();
    $end = now()->subDay();
    $sub->update(['current_period_end' => $end]);

    $r = app(SubscriptionService::class)->renewDue();
    $sub->refresh();
    expect($r)->toBe(['due' => 1, 'expired' => 0])->and($sub->status->value)->toBe('past_due')->and($sub->reminder_sent_at)->not->toBeNull();
    Notification::assertSentTo($user, RenewalDueNotification::class);
    expect(app(SubscriptionService::class)->renewDue()['due'])->toBe(0); // un seul rappel

    pay($plan, $user, 17, 2); // règlement de la reconduction
    $sub->refresh();
    expect($sub->status->value)->toBe('active')->and($sub->current_period_start->isSameAs('Y-m-d H:i:s', $end))->toBeTrue()
        ->and($sub->payments)->toHaveCount(2);

    $sub->update(['status' => 'past_due', 'current_period_end' => now()->subDays(5)]);
    expect(app(SubscriptionService::class)->renewDue()['expired'])->toBe(1)
        ->and($sub->fresh()->status->value)->toBe('expired');
});

it('place la formule dans le panier lors de la reconduction quand Commerce est présent', function () {
    Notification::fake();
    $plan = planFixture();
    $user = userWithRole('student');
    pay($plan, $user, 18);
    Subscription::query()->first()->update(['current_period_end' => now()->subHour()]);

    app(SubscriptionService::class)->renewDue();

    expect(DB::table('cart_items')->where('purchasable_type', 'subscription')->where('purchasable_ulid', $plan->ulid)->count())->toBe(1);
});

it('gère l’essai : prix nul la première fois, prix plein ensuite', function () {
    $plan = planFixture(['trial_days' => 7]);
    $user = userWithRole('student');
    expect($plan->purchasablePrice($user))->toBe(0)->and($plan->purchasablePrice(null))->toBe(15000);

    pay($plan, $user, 19); // order_items absent de la base de test : montant inconnu => pas d'essai
    $sub = Subscription::query()->first();
    expect($plan->purchasablePrice($user))->toBe(15000)->and($sub->status->value)->not->toBeNull();
});

it('retire l’accès au remboursement', function () {
    $plan = planFixture();
    $user = userWithRole('student');
    pay($plan, $user, 20);
    $items = [['type' => 'subscription', 'ulid' => $plan->ulid, 'quantity' => 1, 'order_item_id' => 20]];

    event(new OrderRefunded(1, $user->id, $items));

    expect(app(SubscriptionAccess::class)->grants($user, COURSE_ULID))->toBeFalse()
        ->and(Subscription::query()->first()->status->value)->toBe('expired');
});

it('affiche les tarifs publics et l’espace apprenant', function () {
    $plan = planFixture();
    $user = userWithRole('student');
    pay($plan, $user, 21);

    $this->get(route('abonnements.index'))->assertOk()->assertInertia(fn ($p) => $p->component('Public/Abonnements/Index')->has('plans', 1));
    $this->actingAs($user)->get(route('apprenant.subscription'))->assertOk()
        ->assertInertia(fn ($p) => $p->component('Apprenant/Abonnement')->has('subscriptions', 1));
    $this->actingAs(userWithRole('student'))->get(route('apprenant.subscription'))->assertInertia(fn ($p) => $p->has('subscriptions', 0));
});

it('gère les formules en administration avec les permissions', function () {
    $staff = userWithRole('staff');
    $this->actingAs($staff)->get(route('admin.subscriptions.index'))->assertForbidden();

    $staff->givePermissionTo(Permission::findOrCreate('subscriptions.subscription.view', 'web'));
    $this->actingAs($staff)->get(route('admin.subscriptions.index'))->assertOk();
    $this->actingAs($staff)->post(route('admin.subscriptions.plans.store'), [])->assertForbidden();

    $admin = userWithRole('super-admin');
    $this->actingAs($admin)->post(route('admin.subscriptions.plans.store'), [
        'name' => 'Pro', 'price' => 20000, 'period' => 'quarterly', 'trial_days' => 0, 'status' => 'active', 'course_ulids' => [COURSE_ULID],
    ])->assertRedirect();
    $plan = Plan::query()->where('name', 'Pro')->firstOrFail();
    expect($plan->courseUlids())->toBe([COURSE_ULID]);

    $this->actingAs($admin)->delete(route('admin.subscriptions.plans.destroy', $plan))->assertRedirect();
    expect(Plan::query()->count())->toBe(0);

    $this->actingAs(userWithRole('student'))->get(route('admin.subscriptions.index'))->assertForbidden();
});

it('répond 404 quand le module est désactivé', function () {
    app(ModuleRegistry::class)->disable('abonnements');

    $this->get('/abonnements')->assertNotFound();
    $this->actingAs(userWithRole('student'))->get('/apprenant/abonnement')->assertNotFound();
});
