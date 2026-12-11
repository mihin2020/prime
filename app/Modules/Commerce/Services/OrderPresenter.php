<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Services;

use App\Modules\Commerce\Enums\PaymentStatus;
use App\Modules\Commerce\Gateways\GatewayRegistry;
use App\Modules\Commerce\Models\Installment;
use App\Modules\Commerce\Models\Invoice;
use App\Modules\Commerce\Models\Order;
use App\Modules\Commerce\Models\Payment;

/** Mise en forme des commandes pour les pages Inertia (aucun identifiant interne exposé, sauf ids de lignes pour le remboursement). */
class OrderPresenter
{
    public function __construct(private readonly GatewayRegistry $gateways) {}

    public function methodLabel(?string $method): string
    {
        return match ($method) {
            'orange_money' => 'Orange Money',
            'moov_money' => 'Moov Money',
            'bank_transfer' => 'Virement',
            'cash' => 'Espèces',
            null => '—',
            default => $method,
        };
    }

    /** Résumé pour une liste (relations items attendues). */
    public function summary(Order $order): array
    {
        $count = $order->items->count();

        return [
            'ulid' => $order->ulid,
            'reference' => $order->reference,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'status_tone' => $order->status->tone(),
            'content' => $count === 1 ? $order->items->first()->title : $order->items->pluck('title')->take(2)->implode(', ').($count > 2 ? ' et '.($count - 2).' autre(s)' : ''),
            'total' => $order->total_amount,
            'paid' => $order->paid_amount,
            'refunded' => $order->refunded_amount,
            'method' => $this->methodLabel($order->payment_method),
            'plan' => $order->payment_plan->label(),
            'created_at' => $order->created_at?->toIso8601String(),
        ];
    }

    /** Détail complet (items, installments, payments, invoices, refunds, user chargés). */
    public function detail(Order $order, bool $admin = false): array
    {
        return [
            ...$this->summary($order),
            'subtotal' => $order->subtotal_amount,
            'discount' => $order->discount_amount,
            'coupon_code' => $order->coupon_code,
            'tax_rate' => $order->tax_rate_bp / 100,
            'tax' => $order->tax_amount,
            'balance' => $order->balanceDue(),
            'refundable' => $order->refundable(),
            'billing' => $order->billing,
            'customer' => ['name' => $order->user->name, 'email' => $order->user->email, 'phone' => $order->user->phone ?? null],
            'items' => $order->items->map(fn ($i) => [
                'id' => $i->id,
                'title' => $i->title,
                'type' => $i->purchasable_type,
                'quantity' => $i->quantity,
                'unit_price' => $i->unit_price,
                'discount' => $i->discount_amount,
                'total' => $i->total_amount,
                'revoked' => $i->access_revoked_at !== null,
            ])->values()->all(),
            'installments' => $order->installments->map(fn (Installment $i) => $this->installment($i))->values()->all(),
            'payments' => $order->payments->map(fn (Payment $p) => $this->payment($p, $admin))->values()->all(),
            'invoices' => $order->invoices->map(fn (Invoice $i) => $this->invoice($i, $admin))->values()->all(),
            'refunds' => $order->refunds->map(fn ($r) => [
                'amount' => $r->amount, 'reason' => $r->reason, 'driver_status' => $r->driver_status, 'created_at' => $r->created_at?->toIso8601String(),
            ])->values()->all(),
        ];
    }

    public function installment(Installment $i): array
    {
        return [
            'ulid' => $i->ulid,
            'sequence' => $i->sequence,
            'label' => $i->label,
            'amount' => $i->amount,
            'due_date' => $i->due_date->toDateString(),
            'status' => $i->status->value,
            'status_label' => $i->status->label(),
            'overdue' => $i->isOverdue(),
            'paid_at' => $i->paid_at?->toIso8601String(),
        ];
    }

    public function payment(Payment $p, bool $admin = false): array
    {
        $data = [
            'ulid' => $p->ulid,
            'reference' => $p->reference,
            'method' => $this->methodLabel($p->method),
            'driver' => $p->driver,
            'amount' => $p->amount,
            'status' => $p->status->value,
            'status_label' => $p->status->label(),
            'status_tone' => $p->status->tone(),
            'failure_reason' => $p->failure_reason,
            'receipt_number' => $p->receipt_number,
            'created_at' => $p->created_at?->toIso8601String(),
            'confirmed_at' => $p->confirmed_at?->toIso8601String(),
        ];
        if ($admin) {
            $data += [
                'phone' => $p->phone,
                'proof' => $p->proof_path ? [
                    'name' => $p->proof_original_name,
                    'mime' => $p->proof_mime,
                    'size' => $p->proof_size,
                    'url' => route('admin.payments.proof', $p),
                    'submitted_at' => $p->proof_submitted_at?->toIso8601String(),
                ] : null,
                'reviewable' => in_array($p->status, [PaymentStatus::ProofSubmitted, PaymentStatus::AwaitingProof], true),
                'review_note' => $p->review_note,
                'reviewer' => $p->relationLoaded('reviewer') ? $p->reviewer?->name : null,
                'overpayment' => (bool) ($p->meta['overpayment'] ?? false),
            ];
        }

        return $data;
    }

    public function invoice(Invoice $i, bool $admin = false): array
    {
        return [
            'ulid' => $i->ulid,
            'number' => $i->number,
            'type' => $i->type->value,
            'type_label' => $i->type->label(),
            'total' => $i->total_amount,
            'issued_at' => $i->issued_at->toIso8601String(),
            'url' => $admin ? route('admin.invoices.download', $i) : route('invoices.download', $i),
        ];
    }
}
