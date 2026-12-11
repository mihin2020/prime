<?php

use App\Core\Events\OrderPaid;
use App\Core\Events\OrderRefunded;
use App\Core\Modules\ModuleRegistry;
use App\Models\User;
use App\Modules\Commerce\Enums\CouponScope;
use App\Modules\Commerce\Enums\CouponType;
use App\Modules\Commerce\Enums\InvoiceType;
use App\Modules\Commerce\Enums\OrderStatus;
use App\Modules\Commerce\Enums\PaymentStatus;
use App\Modules\Commerce\Models\Coupon;
use App\Modules\Commerce\Models\Invoice;
use App\Modules\Commerce\Models\Order;
use App\Modules\Commerce\Models\Payment;
use App\Modules\Commerce\Models\PaymentEvent;
use App\Modules\Commerce\Notifications\PaymentSucceededNotification;
use App\Modules\Commerce\Services\InvoiceService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Commerce\Fixtures\CommerceKit;
use Tests\Feature\Commerce\Fixtures\FakeProduct;

beforeEach(function () {
    $this->withoutVite();
    CommerceKit::boot();
    Notification::fake();
});

/** Ajoute un produit au panier puis passe commande ; renvoie le paiement créé. */
function commerce_checkout(User $user, FakeProduct $product, array $overrides = [], int $quantity = 1): Payment
{
    test()->actingAs($user)->post(route('cart.add'), ['type' => 'fake', 'ulid' => $product->ulid, 'quantity' => $quantity]);
    test()->actingAs($user)->post(route('checkout.store'), CommerceKit::checkoutData($overrides))->assertRedirect();

    return Payment::query()->latest('id')->firstOrFail();
}

function commerce_send_webhook(Payment $payment, array $overrides = [], ?string $secret = null): TestResponse
{
    [$body, $signature] = CommerceKit::webhook($payment, $overrides, $secret);

    return test()->call('POST', route('payments.webhook', 'simulated_mobile_money'), [], [], [], CommerceKit::webhookServer($signature), $body);
}

it('recalcule le prix côté serveur et ignore un prix envoyé par le navigateur', function () {
    $product = CommerceKit::product(45000);
    $user = CommerceKit::buyer();

    $this->actingAs($user)->post(route('cart.add'), ['type' => 'fake', 'ulid' => $product->ulid, 'quantity' => 2, 'price' => 1, 'unit_price' => 1]);
    $product->update(['price' => 50000]); // le prix a changé entre l'ajout et la commande

    $this->actingAs($user)->get(route('cart.index'))->assertInertia(fn ($page) => $page
        ->component('Public/Panier/Index')->where('quote.subtotal', 100000)->where('quote.total', 100000));

    $this->actingAs($user)->post(route('checkout.store'), CommerceKit::checkoutData(['total' => 1, 'amount' => 1, 'price' => 1]))->assertRedirect();

    $order = Order::query()->with('items')->firstOrFail();
    expect($order->total_amount)->toBe(100000)
        ->and($order->items->first()->unit_price)->toBe(50000)
        ->and(Payment::query()->first()->amount)->toBe(100000);
});

it('signale un élément devenu non achetable et bloque la commande', function () {
    $product = CommerceKit::product();
    $user = CommerceKit::buyer();
    $this->actingAs($user)->post(route('cart.add'), ['type' => 'fake', 'ulid' => $product->ulid]);
    $product->update(['purchasable' => false]);

    $this->actingAs($user)->get(route('cart.index'))->assertInertia(fn ($page) => $page
        ->where('quote.lines.0.available', false)->where('quote.lines.0.reason', 'Inscriptions closes.'));
    $this->actingAs($user)->post(route('checkout.store'), CommerceKit::checkoutData())->assertSessionHasErrors('cart');
    expect(Order::count())->toBe(0);
});

it('applique un coupon valable et refuse un coupon expiré ou sous le minimum', function () {
    $product = CommerceKit::product(50000);
    Coupon::create(['code' => 'BIENVENUE10', 'scope' => CouponScope::Global, 'discount_type' => CouponType::Percent, 'value' => 10, 'is_active' => true]);
    Coupon::create(['code' => 'EXPIRE', 'scope' => CouponScope::Global, 'discount_type' => CouponType::Percent, 'value' => 20, 'is_active' => true, 'expires_at' => now()->subDay()]);
    Coupon::create(['code' => 'GROS', 'scope' => CouponScope::Global, 'discount_type' => CouponType::Fixed, 'value' => 15000, 'is_active' => true, 'min_order_amount' => 100000]);
    $user = CommerceKit::buyer();
    $this->actingAs($user)->post(route('cart.add'), ['type' => 'fake', 'ulid' => $product->ulid]);

    $this->actingAs($user)->post(route('cart.coupon'), ['code' => 'expire'])->assertSessionHasErrors(['coupon' => 'Ce code promo a expiré.']);
    $this->actingAs($user)->post(route('cart.coupon'), ['code' => 'GROS'])->assertSessionHasErrors('coupon');
    $this->actingAs($user)->post(route('cart.coupon'), ['code' => 'bienvenue10'])->assertSessionHasNoErrors();

    $this->actingAs($user)->get(route('cart.index'))->assertInertia(fn ($page) => $page
        ->where('quote.discount', 5000)->where('quote.total', 45000)->where('quote.coupon.code', 'BIENVENUE10'));
});

it('limite le nombre d’utilisations d’un coupon par utilisateur', function () {
    $product = CommerceKit::product(50000);
    Coupon::create(['code' => 'UNEFOIS', 'scope' => CouponScope::Global, 'discount_type' => CouponType::Fixed, 'value' => 5000, 'is_active' => true, 'max_uses_per_user' => 1]);
    $user = CommerceKit::buyer();

    $payment = commerce_checkout($user, $product, ['coupon' => 'UNEFOIS']);
    expect($payment->amount)->toBe(45000);

    $this->actingAs($user)->post(route('cart.add'), ['type' => 'fake', 'ulid' => CommerceKit::product(30000)->ulid]);
    $this->actingAs($user)->post(route('cart.coupon'), ['code' => 'UNEFOIS'])
        ->assertSessionHasErrors(['coupon' => 'Vous avez déjà utilisé ce code promo le nombre de fois autorisé.']);
});

it('archive un coupon déjà utilisé au lieu de le supprimer', function () {
    $product = CommerceKit::product(50000);
    $used = Coupon::create(['code' => 'UTILISE', 'scope' => CouponScope::Global, 'discount_type' => CouponType::Fixed, 'value' => 5000, 'is_active' => true]);
    $unused = Coupon::create(['code' => 'NEUF', 'scope' => CouponScope::Global, 'discount_type' => CouponType::Fixed, 'value' => 5000, 'is_active' => true]);
    commerce_checkout(CommerceKit::buyer(), $product, ['coupon' => 'UTILISE']);
    $admin = userWithRole('super-admin');

    $this->actingAs($admin)->delete(route('admin.coupons.destroy', $used))->assertSessionHasNoErrors();
    $this->actingAs($admin)->delete(route('admin.coupons.destroy', $unused));

    expect($used->fresh()->archived_at)->not->toBeNull()->and(Coupon::where('code', 'NEUF')->exists())->toBeFalse();
});

it('refuse un webhook à la signature invalide', function () {
    Event::fake([OrderPaid::class]);
    $payment = commerce_checkout(CommerceKit::buyer(), CommerceKit::product());

    commerce_send_webhook($payment, secret: 'mauvais-secret')->assertStatus(401);

    expect($payment->fresh()->status)->toBe(PaymentStatus::Pending)
        ->and(PaymentEvent::where('outcome', 'rejected')->count())->toBe(1);
    Event::assertNotDispatched(OrderPaid::class);
});

it('refuse un webhook dont le montant ou la devise ne correspondent pas', function () {
    Event::fake([OrderPaid::class]);
    $payment = commerce_checkout(CommerceKit::buyer(), CommerceKit::product(45000));

    commerce_send_webhook($payment, ['amount' => 100])->assertStatus(422);
    commerce_send_webhook($payment, ['currency' => 'EUR'])->assertStatus(422);
    commerce_send_webhook($payment, ['reference' => 'PAY-INCONNU'])->assertStatus(422);

    expect($payment->fresh()->status)->toBe(PaymentStatus::Pending)
        ->and($payment->order->fresh()->status)->toBe(OrderStatus::Pending);
    Event::assertNotDispatched(OrderPaid::class);
});

it('ne crédite qu’une fois un même événement reçu deux fois (idempotence)', function () {
    Event::fake([OrderPaid::class]);
    $payment = commerce_checkout(CommerceKit::buyer(), CommerceKit::product());
    [$body, $signature] = CommerceKit::webhook($payment);

    $this->call('POST', route('payments.webhook', 'simulated_mobile_money'), [], [], [], CommerceKit::webhookServer($signature), $body)->assertOk();
    $this->call('POST', route('payments.webhook', 'simulated_mobile_money'), [], [], [], CommerceKit::webhookServer($signature), $body)->assertOk();

    Event::assertDispatchedTimes(OrderPaid::class, 1);
    expect(PaymentEvent::where('outcome', 'processed')->count())->toBe(1)
        ->and(Invoice::count())->toBe(1)
        ->and($payment->order->fresh()->paid_amount)->toBe($payment->amount);
});

it('n’accorde l’accès qu’après confirmation, jamais sur le retour du navigateur', function () {
    Event::fake([OrderPaid::class]);
    $user = CommerceKit::buyer();
    $payment = commerce_checkout($user, CommerceKit::product());

    $this->actingAs($user)->get(route('payments.return', $payment))->assertOk()
        ->assertInertia(fn ($page) => $page->component('Public/Paiement/Statut')->where('payment.status', 'pending'));
    $this->actingAs($user)->get(route('payments.return', $payment).'?status=success&paid=1')->assertOk();
    Event::assertNotDispatched(OrderPaid::class);
    expect($payment->fresh()->status)->toBe(PaymentStatus::Pending);

    // Validation sur la page hébergée simulée → notification signée → confirmation.
    $this->actingAs($user)->get(route('payments.simulator', $payment))->assertOk();
    $this->actingAs($user)->post(route('payments.simulator.decide', $payment), ['decision' => 'approve'])->assertRedirect(route('payments.return', $payment));

    Event::assertDispatched(OrderPaid::class, fn (OrderPaid $e) => $e->orderId === $payment->order_id && $e->partial === false
        && $e->items[0]['type'] === 'fake' && $e->userId === $user->id);
    expect($payment->order->fresh()->status)->toBe(OrderStatus::Paid);
    Notification::assertSentTo($user, PaymentSucceededNotification::class);
});

it('marque la commande échouée si le paiement est refusé sur le simulateur', function () {
    Event::fake([OrderPaid::class]);
    $user = CommerceKit::buyer();
    $payment = commerce_checkout($user, CommerceKit::product());

    $this->actingAs($user)->post(route('payments.simulator.decide', $payment), ['decision' => 'refuse']);

    expect($payment->fresh()->status)->toBe(PaymentStatus::Failed)
        ->and($payment->order->fresh()->status)->toBe(OrderStatus::Failed);
    Event::assertNotDispatched(OrderPaid::class);
});

it('ouvre l’accès après validation du virement par l’administrateur', function () {
    Event::fake([OrderPaid::class]);
    $user = CommerceKit::buyer();
    $payment = commerce_checkout($user, CommerceKit::product(100000), ['payment_method' => 'bank_transfer', 'phone' => null]);
    expect($payment->status)->toBe(PaymentStatus::AwaitingProof)
        ->and($payment->order->status)->toBe(OrderStatus::AwaitingProof);

    // Le type réel est contrôlé : un exécutable renommé en .pdf est refusé.
    $this->actingAs($user)->post(route('payments.proof', $payment), ['proof' => UploadedFile::fake()->createWithContent('preuve.pdf', "MZ\x90\x00binaire")])
        ->assertSessionHasErrors('proof');
    $this->actingAs($user)->post(route('payments.proof', $payment), ['proof' => UploadedFile::fake()->createWithContent('preuve.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF")])
        ->assertSessionHasNoErrors();
    $payment->refresh();
    expect($payment->status)->toBe(PaymentStatus::ProofSubmitted)->and($payment->proof_path)->not->toContain('preuve');
    Event::assertNotDispatched(OrderPaid::class);

    // Un apprenant ne peut pas valider ; l'administrateur voit la preuve puis valide.
    $this->actingAs($user)->post(route('admin.payments.approve', $payment))->assertForbidden();
    $admin = userWithRole('super-admin');
    $this->actingAs($admin)->get(route('admin.payments.proof', $payment))->assertOk();
    $this->actingAs($admin)->post(route('admin.payments.approve', $payment), ['note' => 'Montant vérifié sur le relevé'])->assertSessionHasNoErrors();

    Event::assertDispatchedTimes(OrderPaid::class, 1);
    expect($payment->order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and($payment->fresh()->reviewed_by)->toBe($admin->id)
        ->and(Invoice::count())->toBe(1);
});

it('numérote les factures de façon continue par année', function () {
    $year = now()->format('Y');
    foreach ([1, 2, 3] as $i) {
        $payment = commerce_checkout(CommerceKit::buyer(), CommerceKit::product(10000 * $i));
        commerce_send_webhook($payment)->assertOk();
    }

    expect(Invoice::orderBy('id')->pluck('number')->all())
        ->toBe(["PRA-{$year}-00001", "PRA-{$year}-00002", "PRA-{$year}-00003"]);

    $invoice = Invoice::first();
    expect(fn () => $invoice->update(['total_amount' => 1]))->toThrow(LogicException::class);
    expect(app(InvoiceService::class)->contents($invoice))->toStartWith('%PDF');
});

it('refuse à un utilisateur la facture d’un autre', function () {
    $owner = CommerceKit::buyer();
    $payment = commerce_checkout($owner, CommerceKit::product());
    commerce_send_webhook($payment)->assertOk();
    $invoice = Invoice::firstOrFail();

    $this->actingAs($owner)->get(route('invoices.download', $invoice))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->actingAs(CommerceKit::buyer())->get(route('invoices.download', $invoice))->assertNotFound();
    $this->actingAs(CommerceKit::buyer())->get(route('payments.return', $payment))->assertNotFound();
});

it('découpe un échéancier 50 % / 50 % avec facture d’acompte puis de solde', function () {
    Event::fake([OrderPaid::class]);
    $user = CommerceKit::buyer();
    $payment = commerce_checkout($user, CommerceKit::product(300001), ['payment_plan' => 'half']);
    $order = $payment->order()->with('installments')->first();

    expect($order->installments->pluck('amount')->all())->toBe([150001, 150000])
        ->and($order->installments[0]->due_date->toDateString())->toBe(today()->toDateString())
        ->and($order->installments[1]->due_date->toDateString())->toBe(today()->addDays(60)->toDateString())
        ->and($payment->amount)->toBe(150001);

    commerce_send_webhook($payment)->assertOk();
    Event::assertDispatched(OrderPaid::class, fn (OrderPaid $e) => $e->partial === true);
    expect($order->fresh()->status)->toBe(OrderStatus::PartiallyPaid)
        ->and(Invoice::first()->type)->toBe(InvoiceType::Deposit);

    // Paiement de la seconde échéance depuis l'espace apprenant.
    $this->actingAs($user)->get(route('apprenant.orders'))->assertOk()->assertInertia(fn ($page) => $page->component('Apprenant/Achats')->has('installments', 1));
    $this->actingAs($user)->post(route('apprenant.installments.pay', $order->installments[1]), ['payment_method' => 'moov_money', 'phone' => '70 11 22 33'])->assertRedirect();
    $second = Payment::query()->latest('id')->first();
    expect($second->amount)->toBe(150000);
    commerce_send_webhook($second)->assertOk();

    Event::assertDispatched(OrderPaid::class, fn (OrderPaid $e) => $e->partial === false);
    expect($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and(Invoice::orderByDesc('id')->first()->type)->toBe(InvoiceType::Balance);
});

it('découpe un paiement en 3 fois et refuse un échéancier sous le montant minimal', function () {
    $user = CommerceKit::buyer();
    $payment = commerce_checkout($user, CommerceKit::product(400000), ['payment_plan' => 'three']);
    $installments = $payment->order->installments()->get();

    expect($installments->pluck('amount')->all())->toBe([133334, 133333, 133333])
        ->and($installments->pluck('label')->all())->toBe(['Échéance 1/3', 'Échéance 2/3', 'Échéance 3/3'])
        ->and($installments[2]->due_date->toDateString())->toBe(today()->addDays(60)->toDateString());

    $other = CommerceKit::buyer();
    $this->actingAs($other)->post(route('cart.add'), ['type' => 'fake', 'ulid' => CommerceKit::product(20000)->ulid]);
    $this->actingAs($other)->post(route('checkout.store'), CommerceKit::checkoutData(['payment_plan' => 'three']))->assertSessionHasErrors('payment_plan');
});

it('rembourse partiellement puis totalement après confirmation du mot de passe', function () {
    Event::fake([OrderPaid::class, OrderRefunded::class]);
    $payment = commerce_checkout(CommerceKit::buyer(), CommerceKit::product(60000));
    commerce_send_webhook($payment)->assertOk();
    $order = $payment->order()->with('items')->first();
    $admin = userWithRole('super-admin');

    $this->actingAs($admin)->get(route('admin.orders.refund.create', $order))->assertRedirect(route('password.confirm'));

    $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('admin.orders.refund.store', $order), ['amount' => 20000, 'reason' => 'Geste commercial'])->assertSessionHasNoErrors();
    expect($order->fresh()->status)->toBe(OrderStatus::PartiallyRefunded);

    $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('admin.orders.refund.store', $order), ['amount' => 40001, 'reason' => 'Trop important'])->assertSessionHasErrors('amount');
    $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('admin.orders.refund.store', $order), ['amount' => 40000, 'reason' => 'Annulation de la participation'])->assertSessionHasNoErrors();

    expect($order->fresh()->status)->toBe(OrderStatus::Refunded)
        ->and(Invoice::where('type', 'credit_note')->count())->toBe(2);
    Event::assertDispatched(OrderRefunded::class, fn (OrderRefunded $e) => count($e->items) === 1 && $e->items[0]['order_item_id'] === $order->items->first()->id);
});

it('fusionne le panier du visiteur à la connexion', function () {
    $product = CommerceKit::product();
    $user = CommerceKit::buyer();
    $user->forceFill(['password' => 'MotDePasse2027!'])->save();

    $this->post(route('cart.add'), ['type' => 'fake', 'ulid' => $product->ulid, 'quantity' => 2]);
    $this->get(route('cart.index'))->assertInertia(fn ($page) => $page->where('cartCount', 1)->where('quote.subtotal', 90000));

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'MotDePasse2027!']);
    $this->actingAs($user)->get(route('cart.index'))->assertInertia(fn ($page) => $page->where('quote.lines.0.quantity', 2)->where('cartCount', 1));
});

it('réserve l’administration des commandes au personnel autorisé', function () {
    $this->actingAs(CommerceKit::buyer())->get(route('admin.orders.index'))->assertForbidden();
    $this->actingAs(userWithRole('staff'))->get(route('admin.orders.index'))->assertForbidden();
    $this->actingAs(userWithRole('super-admin'))->get(route('admin.orders.index'))->assertOk();
    $this->actingAs(userWithRole('super-admin'))->get(route('admin.coupons.index'))->assertOk();
});

it('répond 404 quand le module est désactivé', function () {
    app(ModuleRegistry::class)->disable('commerce');

    $this->get('/panier')->assertNotFound();
    $this->actingAs(CommerceKit::buyer())->get('/apprenant/achats')->assertNotFound();
    $this->postJson('/webhooks/paiement/simulated_mobile_money', [])->assertNotFound();
});
