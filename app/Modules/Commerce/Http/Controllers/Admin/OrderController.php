<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Commerce\Enums\InstallmentStatus;
use App\Modules\Commerce\Enums\OrderStatus;
use App\Modules\Commerce\Enums\PaymentStatus;
use App\Modules\Commerce\Gateways\AbstractGateway;
use App\Modules\Commerce\Gateways\GatewayRegistry;
use App\Modules\Commerce\Gateways\ManualCashGateway;
use App\Modules\Commerce\Http\Controllers\InvoiceController;
use App\Modules\Commerce\Http\Requests\CashPaymentRequest;
use App\Modules\Commerce\Http\Requests\ReviewPaymentRequest;
use App\Modules\Commerce\Models\Installment;
use App\Modules\Commerce\Models\Invoice;
use App\Modules\Commerce\Models\Order;
use App\Modules\Commerce\Models\Payment;
use App\Modules\Commerce\Models\PaymentEvent;
use App\Modules\Commerce\Services\InvoiceService;
use App\Modules\Commerce\Services\OrderPresenter;
use App\Modules\Commerce\Services\PaymentProcessor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Administration des commandes et paiements (maquette AdminCommandes, REP-03). */
class OrderController extends Controller
{
    private const TABS = ['toutes', 'a-valider', 'payees', 'echeances', 'remboursees', 'echouees'];

    public function index(Request $request, OrderPresenter $presenter, GatewayRegistry $gateways): Response
    {
        $tab = in_array($request->query('onglet'), self::TABS, true) ? $request->query('onglet') : 'toutes';
        $search = trim((string) $request->query('q', ''));

        $orders = null;
        $installments = null;
        if ($tab === 'echeances') {
            // Tableau des impayés et des échéances à venir (REP-03).
            $installments = Installment::query()->where('status', InstallmentStatus::Pending)
                ->whereHas('order', fn ($q) => $q->whereNotIn('status', [OrderStatus::Cancelled, OrderStatus::Refunded]))
                ->with('order.user')->orderBy('due_date')->paginate(30)->withQueryString()
                ->through(fn (Installment $i) => [
                    ...$presenter->installment($i),
                    'order_ulid' => $i->order->ulid,
                    'order_reference' => $i->order->reference,
                    'customer' => $i->order->user->name,
                ]);
        } else {
            $orders = $this->filtered($tab, $search)->with(['items', 'user'])->latest('id')->paginate(20)->withQueryString()
                ->through(fn (Order $o) => [...$presenter->summary($o), 'customer' => $o->billing['organization'] ?? null ?: $o->user->name]);
        }

        $selected = null;
        if ($ulid = $request->query('commande')) {
            $order = Order::query()->where('ulid', $ulid)->with(['items', 'installments', 'payments.reviewer', 'invoices', 'refunds', 'user'])->first();
            $selected = $order ? $presenter->detail($order, true) : null;
        }

        $pending = Installment::query()->where('status', InstallmentStatus::Pending)
            ->whereHas('order', fn ($q) => $q->whereNotIn('status', [OrderStatus::Cancelled, OrderStatus::Refunded]));

        return Inertia::render('Admin/Commerce/Orders', [
            'tab' => $tab,
            'search' => $search,
            'orders' => $orders,
            'installments' => $installments,
            'selected' => $selected,
            'counts' => [
                'a-valider' => Payment::query()->where('status', PaymentStatus::ProofSubmitted)->count(),
                'echeances' => (clone $pending)->count(),
            ],
            'receivables' => [
                'overdue' => (int) (clone $pending)->whereDate('due_date', '<', today())->sum('amount'),
                'upcoming' => (int) (clone $pending)->whereBetween('due_date', [today(), today()->addDays(30)])->sum('amount'),
            ],
            'gateways' => collect($gateways->all())->map(fn (AbstractGateway $g) => $this->gatewayRow($g))->values(),
            'can' => [
                'manage' => $request->user()->can('commerce.order.manage'),
                'refund' => $request->user()->can('commerce.refund.create'),
                'gateways' => $request->user()->can('commerce.gateway.manage'),
            ],
        ]);
    }

    public function approve(ReviewPaymentRequest $request, Payment $payment, PaymentProcessor $processor): RedirectResponse
    {
        if (! in_array($payment->status, [PaymentStatus::ProofSubmitted, PaymentStatus::AwaitingProof], true)) {
            return back()->withErrors(['payment' => 'Ce paiement ne peut pas être validé.']);
        }
        $processor->succeed($payment, 'admin', $request->user(), $request->input('note'));

        return back()->with('success', 'Paiement validé : accès ouvert, facture générée, e-mail envoyé.');
    }

    public function reject(ReviewPaymentRequest $request, Payment $payment, PaymentProcessor $processor): RedirectResponse
    {
        if (! $processor->fail($payment, (string) $request->input('note'), 'admin', $request->user())) {
            return back()->withErrors(['payment' => 'Ce paiement ne peut plus être refusé.']);
        }

        return back()->with('success', 'Paiement refusé. Le client en est informé par e-mail.');
    }

    public function proof(Payment $payment): HttpResponse
    {
        abort_if($payment->proof_path === null || ! Storage::disk('local')->exists($payment->proof_path), 404);
        $name = preg_replace('/[^A-Za-z0-9._-]/', '_', $payment->proof_original_name ?? 'preuve');

        return Storage::disk('local')->response($payment->proof_path, $name, [
            'Content-Type' => $payment->proof_mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], 'inline');
    }

    /** Encaissement en espèces saisi par un comptable, avec reçu numéroté. */
    public function cash(CashPaymentRequest $request, Order $order, PaymentProcessor $processor, InvoiceService $invoices, GatewayRegistry $gateways): RedirectResponse
    {
        abort_unless($gateways->find(ManualCashGateway::KEY)?->isEnabled(), 404);
        $installment = $order->installments()->where('ulid', $request->input('installment'))->where('status', InstallmentStatus::Pending)->first();
        if ($installment === null || ! $order->status->acceptsPayment()) {
            return back()->withErrors(['installment' => 'Cette échéance ne peut pas être encaissée.']);
        }

        $payment = DB::transaction(function () use ($order, $installment, $invoices): Payment {
            $installment->payments()->whereIn('status', [PaymentStatus::Pending, PaymentStatus::AwaitingProof])
                ->update(['status' => PaymentStatus::Cancelled, 'updated_at' => now()]);
            $payment = Payment::query()->create([
                'order_id' => $order->id, 'installment_id' => $installment->id, 'user_id' => $order->user_id,
                'driver' => ManualCashGateway::KEY, 'method' => 'cash', 'amount' => $installment->amount,
                'currency' => $order->currency, 'status' => PaymentStatus::Pending,
            ]);
            $payment->forceFill(['receipt_number' => $invoices->nextNumber('REC', (int) now()->format('Y'))['number']])->save();

            return $payment;
        });
        $processor->succeed($payment, 'cash', $request->user(), $request->input('note'));

        return back()->with('success', 'Encaissement enregistré (reçu '.$payment->receipt_number.').');
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        if ($order->paid_amount > 0 || ! in_array($order->status, [OrderStatus::Pending, OrderStatus::AwaitingProof, OrderStatus::Failed], true)) {
            return back()->withErrors(['order' => 'Seule une commande sans aucun paiement peut être annulée ; sinon, procédez à un remboursement.']);
        }
        DB::transaction(function () use ($order): void {
            $order->payments()->whereIn('status', [PaymentStatus::Pending, PaymentStatus::AwaitingProof, PaymentStatus::ProofSubmitted])
                ->update(['status' => PaymentStatus::Cancelled, 'updated_at' => now()]);
            $order->installments()->where('status', InstallmentStatus::Pending)->update(['status' => InstallmentStatus::Cancelled]);
            $order->forceFill(['status' => OrderStatus::Cancelled, 'cancelled_at' => now()])->save();
        });
        activity('commerce')->performedOn($order)->causedBy($request->user())->log('Commande annulée');

        return back()->with('success', 'Commande annulée.');
    }

    public function invoice(Invoice $invoice, InvoiceService $invoices): HttpResponse
    {
        return InvoiceController::pdf($invoice, $invoices);
    }

    /** Export comptable CSV des pièces émises sur une période (INV-04). */
    public function export(Request $request): StreamedResponse
    {
        $data = $request->validate(['du' => ['nullable', 'date'], 'au' => ['nullable', 'date']]);
        $from = isset($data['du']) ? Carbon::parse($data['du'])->startOfDay() : now()->startOfYear();
        $to = isset($data['au']) ? Carbon::parse($data['au'])->endOfDay() : now()->endOfDay();

        return response()->streamDownload(function () use ($from, $to): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Numéro', 'Type', 'Date', 'Commande', 'Client', 'Organisation', 'IFU', 'HT', 'Taxe', 'TTC', 'Devise'], ';');
            Invoice::query()->whereBetween('issued_at', [$from, $to])->with('order')->orderBy('issued_at')->orderBy('id')
                ->each(function (Invoice $i) use ($out): void {
                    $sign = $i->type->value === 'credit_note' ? -1 : 1;
                    fputcsv($out, [
                        $i->number, $i->type->label(), $i->issued_at->format('d/m/Y'), $i->order->reference,
                        $i->billing['name'] ?? '', $i->billing['organization'] ?? '', $i->billing['ifu'] ?? '',
                        $sign * $i->subtotal_amount, $sign * $i->tax_amount, $sign * $i->total_amount, $i->currency,
                    ], ';');
                });
            fclose($out);
        }, 'export-comptable-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filtered(string $tab, string $search): Builder
    {
        return Order::query()
            ->when($tab === 'a-valider', fn ($q) => $q->whereHas('payments', fn ($p) => $p->where('status', PaymentStatus::ProofSubmitted)))
            ->when($tab === 'payees', fn ($q) => $q->whereIn('status', [OrderStatus::Paid, OrderStatus::PartiallyPaid]))
            ->when($tab === 'remboursees', fn ($q) => $q->whereIn('status', [OrderStatus::Refunded, OrderStatus::PartiallyRefunded]))
            ->when($tab === 'echouees', fn ($q) => $q->whereIn('status', [OrderStatus::Failed, OrderStatus::Cancelled]))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('reference', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                ->orWhereHas('invoices', fn ($i) => $i->where('number', 'like', "%{$search}%"))));
    }

    private function gatewayRow(AbstractGateway $g): array
    {
        $last = PaymentEvent::query()->where('driver', $g->key())->latest('id')->first();

        return [
            'key' => $g->key(),
            'label' => $g->label(),
            'enabled' => $g->isEnabled(),
            'mode' => $g->mode(),
            'has_api_key' => $g->hasApiKey(),
            'webhooks' => $g->supportsWebhooks(),
            'fields' => collect($g->configFields())->map(fn ($label, $key) => ['key' => $key, 'label' => $label, 'value' => $g->config($key, '')])->values(),
            'last_event' => $last ? ['at' => $last->created_at?->toIso8601String(), 'outcome' => $last->outcome] : null,
        ];
    }
}
