<?php

declare(strict_types=1);

namespace App\Modules\LiveClass\Services;

use App\Modules\LiveClass\Models\LiveMeeting;
use App\Modules\Programmes\Enums\SessionStatus;
use Illuminate\Support\Facades\Log;

/**
 * Enregistrements (COH-06) : pose le lien sur la séance ; Programmes l'affiche aux inscrits actifs
 * tant que la durée d'accès de la cohorte (recording_access_months) n'est pas dépassée.
 */
class RecordingSync
{
    public function __construct(private readonly VideoProviderRegistry $providers) {}

    /** Interroge le prestataire ; vrai si un lien a été posé. */
    public function sync(LiveMeeting $meeting): bool
    {
        try {
            $recordings = $this->providers->get($meeting->provider)->recordings($meeting->meeting_id);
        } catch (\Throwable $e) {
            Log::warning('LiveClass : enregistrements indisponibles', ['reunion' => $meeting->meeting_id, 'erreur' => $e->getMessage()]);

            return false;
        }

        return isset($recordings[0]['url']) && $this->apply($meeting, $recordings[0]['url']);
    }

    /** Pose le lien, sauf si un lien saisi à la main existe déjà. */
    public function apply(LiveMeeting $meeting, string $url): bool
    {
        if ($meeting->course_lesson_id !== null) {
            $lesson = $meeting->lesson;
            if ($lesson->live_recording_url !== null && $lesson->live_recording_url !== $meeting->recording_url) {
                return false;
            }
            $lesson->forceFill(['live_recording_url' => $url])->save();
            $meeting->forceFill(['recording_url' => $url, 'recording_synced_at' => now()])->save();

            return true;
        }
        $session = $meeting->session;
        if ($session->recording_url !== null && $session->recording_url !== $meeting->recording_url) {
            return false;
        }
        $session->forceFill(['recording_url' => $url])->save();
        $meeting->forceFill(['recording_url' => $url, 'recording_synced_at' => now()])->save();

        return true;
    }

    /** Séances terminées sans enregistrement, sur les 30 derniers jours. */
    public function syncPending(): int
    {
        $count = 0;
        LiveMeeting::query()->with('session')
            ->whereHas('session', fn ($q) => $q->where('ends_at', '<', now())->where('ends_at', '>', now()->subDays(30))
                ->where('status', '!=', SessionStatus::Cancelled->value)->whereNull('recording_url'))
            ->each(function (LiveMeeting $m) use (&$count): void {
                if ($this->sync($m)) {
                    $count++;
                }
            });

        LiveMeeting::query()->with('lesson')->whereNotNull('course_lesson_id')
            ->whereHas('lesson', fn ($q) => $q->whereNull('live_recording_url')->where('live_starts_at', '<', now())->where('live_starts_at', '>', now()->subDays(31)))
            ->each(function (LiveMeeting $m) use (&$count): void {
                if ($m->lesson->liveEndsAt()?->isPast() && $this->sync($m)) {
                    $count++;
                }
            });

        return $count;
    }
}
