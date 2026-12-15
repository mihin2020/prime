<?php

declare(strict_types=1);

namespace App\Modules\Cours\Listeners;

use App\Core\Events\OrderRefunded;
use App\Modules\Cours\Models\Course;
use App\Modules\Cours\Models\CourseBundle;
use App\Modules\Cours\Services\EnrollmentService;

/** Commande remboursée : retire l'accès aux cours (et aux cours des packs) concernés (ECO-06). */
class CancelOnOrderRefunded
{
    public function __construct(private readonly EnrollmentService $enrollments) {}

    public function handle(OrderRefunded $event): void
    {
        foreach ($event->items as $item) {
            $type = $item['type'] ?? null;
            if ($type === Course::PURCHASABLE_TYPE) {
                $course = Course::withTrashed()->where('ulid', $item['ulid'])->first();
                if ($course !== null) {
                    $this->enrollments->cancel($course, $event->userId, $item['order_item_id'] ?? null);
                }
            } elseif ($type === CourseBundle::PURCHASABLE_TYPE) {
                $bundle = CourseBundle::withTrashed()->where('ulid', $item['ulid'])->with('courses')->first();
                foreach ($bundle?->courses ?? [] as $course) {
                    $this->enrollments->cancel($course, $event->userId, null, $bundle->ulid);
                }
            }
        }
    }
}
