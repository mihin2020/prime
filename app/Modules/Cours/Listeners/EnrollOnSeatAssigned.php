<?php

declare(strict_types=1);

namespace App\Modules\Cours\Listeners;

use App\Core\Events\SeatAssigned;
use App\Models\User;
use App\Modules\Cours\Enums\EnrollmentSource;
use App\Modules\Cours\Models\Course;
use App\Modules\Cours\Services\EnrollmentService;

/** Place de groupe affectée à un collaborateur : inscription au cours (idempotent). */
class EnrollOnSeatAssigned
{
    public function __construct(private readonly EnrollmentService $enrollments) {}

    public function handle(SeatAssigned $event): void
    {
        if ($event->type !== Course::PURCHASABLE_TYPE) {
            return;
        }
        $user = User::query()->find($event->userId);
        $course = Course::query()->where('ulid', $event->ulid)->first();
        if ($user === null || $course === null) {
            return;
        }

        $this->enrollments->enroll($course, $user, EnrollmentSource::Purchase, $event->orderItemId);
    }
}
