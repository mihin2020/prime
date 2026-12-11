<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Http\Controllers;

use App\Core\Contracts\PurchasableResolver;
use App\Http\Controllers\Controller;
use App\Modules\Commerce\Gateways\GatewayRegistry;
use App\Modules\Commerce\Http\Requests\AddToCartRequest;
use App\Modules\Commerce\Http\Requests\CouponCodeRequest;
use App\Modules\Commerce\Http\Requests\UpdateCartRequest;
use App\Modules\Commerce\Services\CartService;
use App\Modules\Commerce\Services\PricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Panier (ECO-01) : prix recalculés à chaque affichage (ECO-03). */
class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cart,
        private readonly PricingService $pricing,
    ) {}

    public function index(Request $request, GatewayRegistry $gateways): Response
    {
        $quote = $this->pricing->quote($this->cart->lines(), $request->user(), $this->cart->couponCode());

        return Inertia::render('Public/Panier/Index', [
            'quote' => $quote->toArray(),
            'methods' => array_values(array_unique(array_column($gateways->checkoutMethods(), 'label'))),
        ]);
    }

    public function store(AddToCartRequest $request, PurchasableResolver $resolver): RedirectResponse
    {
        $item = $resolver->find($request->string('type')->toString(), $request->string('ulid')->toString());
        if ($item === null) {
            return back()->withErrors(['cart' => 'Cet élément est introuvable.']);
        }
        if (! $item->isPurchasable($request->user())) {
            return back()->withErrors(['cart' => $item->purchaseBlockReason($request->user()) ?? 'Cet élément ne peut pas être acheté actuellement.']);
        }

        $this->cart->add($request->string('type')->toString(), $request->string('ulid')->toString(), (int) ($request->input('quantity') ?? 1), $request->input('source'));
        $message = '« '.$item->purchasableTitle().' » a été ajouté à votre panier.';

        return $request->boolean('stay') ? back()->with('success', $message) : to_route('cart.index')->with('success', $message);
    }

    public function update(UpdateCartRequest $request, string $type, string $ulid): RedirectResponse
    {
        $this->cart->update($type, $ulid, (int) $request->input('quantity'));

        return back();
    }

    public function destroy(string $type, string $ulid): RedirectResponse
    {
        $this->cart->remove($type, $ulid);

        return back()->with('success', 'Article retiré du panier.');
    }

    public function coupon(CouponCodeRequest $request): RedirectResponse
    {
        $code = $request->input('code');
        if ($code === null || trim((string) $code) === '') {
            $this->cart->setCoupon(null);

            return back()->with('success', 'Code promo retiré.');
        }

        $quote = $this->pricing->quote($this->cart->lines(), $request->user(), (string) $code);
        if ($quote->couponError !== null) {
            return back()->withErrors(['coupon' => $quote->couponError]);
        }
        $this->cart->setCoupon((string) $code);

        return back()->with('success', 'Code '.$quote->coupon?->code.' appliqué.');
    }
}
