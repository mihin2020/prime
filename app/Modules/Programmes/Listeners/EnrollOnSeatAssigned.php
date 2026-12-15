<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Listeners;

use App\Core\Events\SeatAssigned;
use App\Models\User;
use App\Modules\Programmes\Enums\EnrollmentSource;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Services\EnrollmentService;

/** Place de groupe affectée à un collaborateur : inscription à la cohorte (idempotent). */
class EnrollOnSeatAssigned
{
    public function __construct(private readonly EnrollmentService $enrollments) {}

    public function handle(SeatAssigned $event): void
    {
        if ($event->type !== Cohort::PURCHASABLE_TYPE) {
            return;
        }
        $user = User::query()->find($event->userId);
        $cohort = Cohort::query()->where('ulid', $event->ulid)->first();
        if ($user === null || $cohort === null) {
            return;
        }

        $this->enrollments->enroll($cohort, $user, EnrollmentSource::Organization, $event->orderItemId);
    }
}
