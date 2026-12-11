<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Commerce\Http\Requests\RefundRequest;
use App\Modules\Commerce\Models\Order;
use App\Modules\Commerce\Services\OrderPresenter;
use App\Modules\Commerce\Services\RefundService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Remboursement total ou partiel (ECO-06), après nouvelle saisie du mot de passe. */
class RefundController extends Controller
{
    public function create(Order $order, OrderPresenter $presenter): Response|RedirectResponse
    {
        $order->load(['items', 'installments', 'payments', 'invoices', 'refunds', 'user']);
        if ($order->refundable() <= 0) {
            return to_route('admin.orders.index', ['commande' => $order->ulid])->with('error', 'Aucun montant remboursable sur cette commande.');
        }

        return Inertia::render('Admin/Commerce/Refund', ['order' => $presenter->detail($order, true)]);
    }

    public function store(RefundRequest $request, Order $order, RefundService $refunds): RedirectResponse
    {
        $refund = $refunds->refund($order, (int) $request->input('amount'), $request->string('reason')->toString(), array_map('intval', $request->input('items', [])), $request->user());

        $message = $refund->driver_status === 'manual'
            ? 'Remboursement enregistré et avoir émis. Le reversement est à effectuer hors plateforme (virement ou espèces).'
            : 'Remboursement effectué et avoir émis.';

        return to_route('admin.orders.index', ['commande' => $order->ulid])->with('success', $message);
    }
}
