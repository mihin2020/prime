<?php

declare(strict_types=1);

namespace App\Modules\LiveClass\Services;

use App\Modules\LiveClass\Models\LiveMeeting;
use App\Modules\Programmes\Enums\SessionStatus;
use Illuminate\Support\Facades\Log;

/**
 * Relevé de présence planifié. Zoom prévient par webhook à la fin de la réunion ; Google Meet ne le
 * fait pas : toute réunion terminée depuis plus de 10 minutes (et moins de 7 jours) dont la présence
 * n'a pas encore été relevée est donc interrogée ici. Le simulateur est ignoré.
 */
class AttendancePoller
{
    public const DELAY_MINUTES = 10;

    public function __construct(private readonly ZoomWebhook $webhook) {}

    /** @return int nombre de réunions relevées */
    public function run(): int
    {
        $count = 0;
        $limit = now()->subMinutes(self::DELAY_MINUTES);

        LiveMeeting::query()->with(['session', 'lesson'])->whereNull('attendance_processed_at')->where('provider', '!=', 'simulated')
            ->where('created_at', '>', now()->subDays(60))->get()
            ->filter(function (LiveMeeting $m) use ($limit): bool {
                $end = $m->lesson?->liveEndsAt() ?? ($m->session && $m->session->status !== SessionStatus::Cancelled ? $m->session->ends_at : null);

                return $end !== null && $end->lt($limit) && $end->gt(now()->subDays(7));
            })
            ->each(function (LiveMeeting $m) use (&$count): void {
                try {
                    $this->webhook->processAttendance($m);
                    $count++;
                } catch (\Throwable $e) {
                    Log::warning('LiveClass : relevé de présence impossible', ['reunion' => $m->meeting_id, 'erreur' => $e->getMessage()]);
                }
            });

        return $count;
    }
}
