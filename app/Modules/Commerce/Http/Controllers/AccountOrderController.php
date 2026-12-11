<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Commerce\Enums\InstallmentStatus;
use App\Modules\Commerce\Enums\OrderStatus;
use App\Modules\Commerce\Enums\PaymentStatus;
use App\Modules\Commerce\Gateways\GatewayRegistry;
use App\Modules\Commerce\Http\Requests\PayInstallmentRequest;
use App\Modules\Commerce\Models\Installment;
use App\Modules\Commerce\Models\Order;
use App\Modules\Commerce\Models\Payment;
use App\Modules\Commerce\Services\OrderPresenter;
use App\Modules\Commerce\Services\PaymentInitiator;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/** Espace apprenant « Achats et factures » (maquette ApprenantAchats). */
class AccountOrderController extends Controller
{
    public function index(Request $request, OrderPresenter $presenter, GatewayRegistry $gateways): Response
    {
        $user = $request->user();
        $years = Order::query()->where('user_id', $user->id)->selectRaw('YEAR(created_at) as y')->distinct()->orderByDesc('y')->pluck('y')->map(fn ($y) => (int) $y)->all();
        $year = (int) $request->integer('annee', $years[0] ?? (int) now()->format('Y'));

        $orders = Order::query()->where('user_id', $user->id)->whereYear('created_at', $year)
            ->with(['items', 'installments', 'invoices', 'payments', 'refunds', 'user'])
            ->latest('id')->get();

        $due = Installment::query()->where('status', InstallmentStatus::Pending)
            ->whereHas('order', fn ($q) => $q->where('user_id', $user->id)->whereIn('status', [
                OrderStatus::Pending, OrderStatus::AwaitingProof, OrderStatus::PartiallyPaid, OrderStatus::Failed,
            ]))
            ->with(['order', 'payments'])->orderBy('due_date')->get()
            ->map(fn (Installment $i) => [
                ...$presenter->installment($i),
                'order_reference' => $i->order->reference,
                'in_review' => $i->payments->contains(fn ($p) => $p->status === PaymentStatus::ProofSubmitted),
                'open_payment' => optional($i->payments->first(fn ($p) => in_array($p->status, [PaymentStatus::Pending, PaymentStatus::AwaitingProof], true)), fn ($p) => route('payments.return', $p)),
            ]);

        return Inertia::render('Apprenant/Achats', [
            'year' => $year,
            'years' => $years === [] ? [$year] : $years,
            'kpis' => [
                'paid' => (int) Payment::query()->where('user_id', $user->id)->where('status', PaymentStatus::Succeeded)->whereYear('confirmed_at', $year)->sum('amount'),
                'orders' => Order::query()->where('user_id', $user->id)->count(),
                'in_review' => Payment::query()->where('user_id', $user->id)->where('status', PaymentStatus::ProofSubmitted)->count(),
            ],
            'orders' => $orders->map(fn (Order $o) => $presenter->detail($o))->values(),
            'installments' => $due->values(),
            'methods' => $gateways->checkoutMethods(),
            'phone' => $user->phone ?? null,
        ]);
    }

    public function pay(PayInstallmentRequest $request, Installment $installment, PaymentInitiator $initiator): HttpResponse
    {
        $installment->load('order');
        abort_unless($installment->order->user_id === $request->user()->id, 404);

        return Inertia::location($initiator->start($installment, $request->string('payment_method')->toString(), $request->input('phone')));
    }
}
