<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Commerce\Enums\PaymentStatus;
use App\Modules\Commerce\Gateways\SimulatedMobileMoneyGateway;
use App\Modules\Commerce\Models\Payment;
use App\Modules\Commerce\Services\OrderPresenter;
use App\Modules\Commerce\Services\PaymentSimulator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Page hébergée SIMULÉE (Orange Money / Moov Money) : aucun débit réel. */
class SimulatorController extends Controller
{
    public function show(Request $request, Payment $payment, OrderPresenter $presenter): Response|RedirectResponse
    {
        $this->guard($request, $payment);
        if ($payment->status !== PaymentStatus::Pending) {
            return to_route('payments.return', $payment);
        }
        $payment->load('order');

        return Inertia::render('Public/Paiement/Simulateur', [
            'payment' => [
                'ulid' => $payment->ulid,
                'reference' => $payment->reference,
                'amount' => $payment->amount,
                'operator' => $presenter->methodLabel($payment->method),
                'method' => $payment->method,
                'phone' => $payment->phone,
                'order_reference' => $payment->order->reference,
                'expires_at' => $payment->meta['simulator']['expires_at'] ?? null,
            ],
        ]);
    }

    public function decide(Request $request, Payment $payment, PaymentSimulator $simulator): RedirectResponse
    {
        $this->guard($request, $payment);
        $data = $request->validate(['decision' => ['required', 'in:approve,refuse']]);
        if ($payment->status === PaymentStatus::Pending) {
            $simulator->decide($payment, $data['decision'] === 'approve', $data['decision'] === 'refuse' ? 'Paiement refusé sur le téléphone (simulation).' : null);
        }

        return to_route('payments.return', $payment);
    }

    private function guard(Request $request, Payment $payment): void
    {
        abort_unless($payment->user_id === $request->user()->id && $payment->driver === SimulatedMobileMoneyGateway::KEY, 404);
    }
}
