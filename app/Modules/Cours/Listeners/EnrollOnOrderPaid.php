<?php

declare(strict_types=1);

namespace App\Modules\Cours\Listeners;

use App\Core\Events\OrderPaid;
use App\Models\User;
use App\Modules\Cours\Enums\EnrollmentSource;
use App\Modules\Cours\Models\Course;
use App\Modules\Cours\Models\CourseBundle;
use App\Modules\Cours\Services\EnrollmentService;
use Illuminate\Support\Facades\Log;

/**
 * Commande payée : inscrit l'acheteur aux cours achetés et à chaque cours des packs achetés.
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
            $type = $item['type'] ?? null;
            $orderItemId = $item['order_item_id'] ?? null;

            // Achat de groupe : les places sont affectées aux collaborateurs (événement SeatAssigned).
            if (str_starts_with((string) ($item['source'] ?? ''), 'org:')) {
                continue;
            }

            if ($type === Course::PURCHASABLE_TYPE) {
                $course = Course::query()->where('ulid', $item['ulid'])->first();
                if ($course === null) {
                    Log::warning('Cours : cours introuvable pour une commande payée.', ['order' => $event->orderUlid, 'ulid' => $item['ulid']]);

                    continue;
                }
                $this->enrollments->enroll($course, $user, EnrollmentSource::Purchase, $orderItemId);
            } elseif ($type === CourseBundle::PURCHASABLE_TYPE) {
                $bundle = CourseBundle::query()->where('ulid', $item['ulid'])->with('courses')->first();
                foreach ($bundle?->courses ?? [] as $course) {
                    $this->enrollments->enroll($course, $user, EnrollmentSource::Bundle, $orderItemId, $bundle->ulid);
                }
            }
        }
    }
}
