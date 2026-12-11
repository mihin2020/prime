<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Http\Controllers;

use App\Core\Settings\SettingsRepository;
use App\Http\Controllers\Controller;
use App\Modules\Commerce\Enums\PaymentPlan;
use App\Modules\Commerce\Gateways\GatewayRegistry;
use App\Modules\Commerce\Http\Requests\CheckoutRequest;
use App\Modules\Commerce\Services\CartService;
use App\Modules\Commerce\Services\CheckoutService;
use App\Modules\Commerce\Services\PricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/** Caisse (ECO-02). */
class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cart,
        private readonly PricingService $pricing,
        private readonly CheckoutService $checkout,
    ) {}

    public function show(Request $request, GatewayRegistry $gateways, SettingsRepository $settings): \Inertia\Response|RedirectResponse
    {
        $user = $request->user();
        $quote = $this->pricing->quote($this->cart->lines($user), $user, $this->cart->couponCode($user));
        if ($quote->isEmpty()) {
            return to_route('cart.index')->with('error', 'Votre panier est vide.');
        }

        return Inertia::render('Public/Paiement/Checkout', [
            'quote' => $quote->toArray(),
            'methods' => $gateways->checkoutMethods(),
            'plans' => $this->checkout->availablePlans($quote->total),
            'billing' => [
                'name' => $user->name,
                'organization' => '',
                'ifu' => '',
                'address' => '',
                'city' => $user->city ?? 'Ouagadougou',
                'country' => $user->country ?? 'BF',
                'phone' => $user->phone ?? '',
            ],
            'cities' => (array) $settings->get('cities', ['Ouagadougou', 'Bobo-Dioulasso']),
        ]);
    }

    public function store(CheckoutRequest $request): Response
    {
        $result = $this->checkout->place(
            $request->user(),
            $request->billing(),
            $request->string('payment_method')->toString(),
            $request->input('phone'),
            PaymentPlan::from($request->string('payment_plan')->toString()),
            $request->input('coupon') ?? $this->cart->couponCode($request->user()),
        );

        // Inertia::location gère aussi une page hébergée externe (futur agrégateur).
        return Inertia::location($result['redirect']);
    }
}
