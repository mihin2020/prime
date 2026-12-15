<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Listeners;

use App\Core\Events\OrderPaid;
use App\Models\User;
use App\Modules\Programmes\Enums\EnrollmentSource;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Services\EnrollmentService;
use Illuminate\Support\Facades\Log;

/**
 * Commande payée : inscrit (ou réactive) l'acheteur à chaque cohorte achetée.
 * Idempotent : un webhook rejoué ne crée ni doublon ni changement.
 */
class EnrollOnOrderPaid
{
    public function __construct(private readonly EnrollmentService $enrollments) {}

    public function handle(OrderPaid $event): void
    {
        $user = User::query()->find($event->userId);
        if ($user === null) {
            return;
        }

        foreach ($event->items as $item) {
            if (($item['type'] ?? null) !== Cohort::PURCHASABLE_TYPE) {
                continue;
            }
            $cohort = Cohort::query()->where('ulid', $item['ulid'])->first();
            if ($cohort === null) {
                Log::warning('Programmes : cohorte introuvable pour une commande payée.', ['order' => $event->orderUlid, 'ulid' => $item['ulid']]);

                continue;
            }

            // Achat de groupe : les places sont affectées aux collaborateurs (événement SeatAssigned),
            // pas à l'acheteur.
            if (str_starts_with((string) ($item['source'] ?? ''), 'org:')) {
                continue;
            }

            // Le module Commerce peut transmettre la source mémorisée au panier (qr, lien, whatsapp…).
            $source = EnrollmentSource::tryFrom((string) ($item['source'] ?? '')) ?? EnrollmentSource::Site;

            $this->enrollments->enroll($cohort, $user, $source, $item['order_item_id'] ?? null);
        }
    }
}
