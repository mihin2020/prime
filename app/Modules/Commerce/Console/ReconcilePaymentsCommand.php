<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Console;

use App\Modules\Commerce\Enums\PaymentStatus;
use App\Modules\Commerce\Gateways\GatewayRegistry;
use App\Modules\Commerce\Gateways\VerificationResult;
use App\Modules\Commerce\Models\Payment;
use App\Modules\Commerce\Services\PaymentProcessor;
use Illuminate\Console\Command;

/** Réconciliation des paiements en attente auprès des prestataires (PAY-02), planifiée chaque jour. */
class ReconcilePaymentsCommand extends Command
{
    protected $signature = 'commerce:reconcile-payments {--older-than=10 : Âge minimal en minutes}';

    protected $description = 'Interroge les prestataires sur les paiements en attente et met à jour leur statut';

    public function handle(GatewayRegistry $gateways, PaymentProcessor $processor): int
    {
        $counts = ['succeeded' => 0, 'failed' => 0, 'pending' => 0];
        Payment::query()->where('status', PaymentStatus::Pending)
            ->where('created_at', '<=', now()->subMinutes((int) $this->option('older-than')))
            ->orderBy('id')
            ->each(function (Payment $payment) use ($gateways, $processor, &$counts): void {
                $gateway = $gateways->find($payment->driver);
                if ($gateway === null || ! $gateway->supportsWebhooks()) {
                    return;
                }
                $result = $gateway->verify($payment);
                match ($result->status) {
                    VerificationResult::SUCCEEDED => $processor->succeed($payment, 'reconciliation', providerReference: $result->providerReference),
                    VerificationResult::FAILED => $processor->fail($payment, $result->reason ?? 'Paiement non abouti.', 'reconciliation'),
                    default => null,
                };
                $counts[$result->status] = ($counts[$result->status] ?? 0) + 1;
            });

        $this->info("Réconciliation : {$counts['succeeded']} confirmé(s), {$counts['failed']} échoué(s), {$counts['pending']} toujours en attente.");

        return self::SUCCESS;
    }
}
