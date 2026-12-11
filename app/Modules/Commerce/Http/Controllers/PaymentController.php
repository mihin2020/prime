<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Commerce\Enums\PaymentStatus;
use App\Modules\Commerce\Gateways\BankTransferGateway;
use App\Modules\Commerce\Gateways\GatewayRegistry;
use App\Modules\Commerce\Http\Requests\ProofUploadRequest;
use App\Modules\Commerce\Models\Payment;
use App\Modules\Commerce\Services\OrderPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Retour navigateur (payments.return) : affiche SEULEMENT l'état du paiement.
 * Il ne confirme jamais rien (ECO-05) ; la page s'actualise jusqu'au webhook.
 */
class PaymentController extends Controller
{
    public function show(Request $request, Payment $payment, GatewayRegistry $gateways, OrderPresenter $presenter): Response
    {
        abort_unless($payment->user_id === $request->user()->id, 404);
        $payment->load(['order.items', 'invoice', 'installment']);
        $order = $payment->order;
        $bank = $payment->driver === BankTransferGateway::KEY ? $gateways->find(BankTransferGateway::KEY) : null;

        return Inertia::render('Public/Paiement/Statut', [
            'payment' => [
                ...$presenter->payment($payment),
                'phone' => $payment->phone,
                'installment' => $payment->installment?->label,
                'proof_submitted' => $payment->proof_submitted_at !== null,
                'expires_at' => $payment->meta['simulator']['expires_at'] ?? null,
                'simulator_url' => $payment->status === PaymentStatus::Pending && $payment->driver === 'simulated_mobile_money' ? route('payments.simulator', $payment) : null,
            ],
            'order' => [
                ...$presenter->summary($order),
                'items_count' => $order->items->count(),
                'balance' => $order->balanceDue(),
            ],
            'invoice' => $payment->invoice ? $presenter->invoice($payment->invoice) : null,
            'bank' => $bank instanceof BankTransferGateway ? $bank->details() : null,
        ]);
    }

    public function proof(ProofUploadRequest $request, Payment $payment): RedirectResponse
    {
        abort_unless($payment->user_id === $request->user()->id, 404);
        if ($payment->status !== PaymentStatus::AwaitingProof) {
            return back()->withErrors(['proof' => 'Ce paiement n’attend pas de preuve de virement.']);
        }

        $file = $request->file('proof');
        $mime = (string) ProofUploadRequest::detectMime($file); // type réel, déjà contrôlé par la requête
        $extension = ProofUploadRequest::ALLOWED[$mime] ?? 'bin';
        // Disque privé, nom aléatoire : le nom d'origine n'est conservé qu'en base pour l'affichage.
        $path = $file->storeAs('commerce/proofs/'.now()->format('Y/m'), Str::random(40).'.'.$extension, 'local');

        $payment->forceFill([
            'proof_path' => $path,
            'proof_original_name' => mb_substr(basename($file->getClientOriginalName()), 0, 190),
            'proof_mime' => $mime,
            'proof_size' => $file->getSize(),
            'proof_submitted_at' => now(),
            'status' => PaymentStatus::ProofSubmitted,
        ])->save();

        activity('commerce')->performedOn($payment)->causedBy($request->user())->log('Preuve de virement déposée');

        return back()->with('success', 'Preuve reçue. Votre accès sera ouvert dès validation par notre équipe (sous 24 h ouvrées).');
    }
}
