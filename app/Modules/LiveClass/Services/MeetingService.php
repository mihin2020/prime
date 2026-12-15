<?php

declare(strict_types=1);

namespace App\Modules\LiveClass\Services;

use App\Modules\Cours\Models\CourseLesson;
use App\Modules\LiveClass\Models\LiveMeeting;
use App\Modules\LiveClass\Services\Providers\VideoProvider;
use App\Modules\Programmes\Enums\SessionStatus;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Models\CohortSession;
use Illuminate\Support\Facades\Log;

/**
 * Création et suivi des réunions de séance (COH-05). Le lien est posé sur la séance ;
 * il n'est jamais inséré dans un e-mail (il n'apparaît aux inscrits que 15 min avant le début, via Programmes).
 */
class MeetingService
{
    public function __construct(private readonly VideoProviderRegistry $providers) {}

    /** @return array{created: int, skipped: int, failed: int, provider: string} */
    public function createForCohort(Cohort $cohort): array
    {
        $provider = $this->providers->active();
        $result = ['created' => 0, 'skipped' => 0, 'failed' => 0, 'provider' => $provider->key()];

        $sessions = CohortSession::query()->where('cohort_id', $cohort->id)->counted()->orderBy('starts_at')->get();
        $existing = LiveMeeting::query()->whereIn('cohort_session_id', $sessions->modelKeys())->pluck('cohort_session_id')->flip();

        foreach ($sessions as $session) {
            if ($existing->has($session->id) || $session->ends_at->isPast()) {
                $result['skipped']++;

                continue;
            }
            try {
                $this->create($session, $cohort, $provider);
                $result['created']++;
            } catch (\Throwable $e) {
                Log::warning('LiveClass : création de réunion impossible', ['session' => $session->id, 'erreur' => $e->getMessage()]);
                $result['failed']++;
            }
        }

        return $result;
    }

    public function createForSession(CohortSession $session): ?LiveMeeting
    {
        if (LiveMeeting::query()->where('cohort_session_id', $session->id)->exists() || $session->status === SessionStatus::Cancelled) {
            return null;
        }
        $session->loadMissing('cohort.programme');

        return $this->create($session, $session->cohort, $this->providers->active());
    }

    /** Met à jour la réunion après un report de séance. */
    public function reschedule(CohortSession $session): void
    {
        $meeting = LiveMeeting::query()->where('cohort_session_id', $session->id)->first();
        if ($meeting === null) {
            return;
        }
        $session->loadMissing('cohort.programme');
        try {
            $this->providers->get($meeting->provider)->updateMeeting($meeting->meeting_id, $this->topic($session, $session->cohort), $session->starts_at, $this->duration($session));
        } catch (\Throwable $e) {
            Log::warning('LiveClass : mise à jour de réunion impossible', ['session' => $session->id, 'erreur' => $e->getMessage()]);
        }
    }

    /** Annule la réunion chez le prestataire et retire le lien de la séance. */
    public function cancel(CohortSession $session): void
    {
        $meeting = LiveMeeting::query()->where('cohort_session_id', $session->id)->first();
        if ($meeting === null) {
            return;
        }
        try {
            $this->providers->get($meeting->provider)->cancelMeeting($meeting->meeting_id);
        } catch (\Throwable $e) {
            Log::warning('LiveClass : annulation de réunion impossible', ['session' => $session->id, 'erreur' => $e->getMessage()]);
        }
        $meeting->delete();
        $session->forceFill(['meeting_url' => null])->save();
    }

    /** Crée la réunion d'une classe en direct de cours et pose le lien sur la leçon. */
    public function createForLesson(CourseLesson $lesson): LiveMeeting
    {
        $existing = LiveMeeting::query()->where('course_lesson_id', $lesson->id)->first();
        if ($existing !== null) {
            return $existing;
        }
        abort_if($lesson->live_starts_at === null, 422, 'Indiquez d’abord la date de la séance.');
        $provider = $this->providers->active();
        $data = $provider->createMeeting($this->lessonTopic($lesson), $lesson->live_starts_at, $this->lessonDuration($lesson));
        $meeting = LiveMeeting::query()->create([
            'course_lesson_id' => $lesson->id,
            'provider' => $provider->key(),
            'meeting_id' => $data['id'],
            'passcode' => $data['password'] ?? null,
        ]);
        $lesson->forceFill(['external_url' => $data['join_url']])->save();

        return $meeting;
    }

    /** Met la réunion d'une leçon à jour après un changement de date ou de durée. */
    public function rescheduleLesson(CourseLesson $lesson): void
    {
        $meeting = LiveMeeting::query()->where('course_lesson_id', $lesson->id)->first();
        if ($meeting === null || $lesson->live_starts_at === null) {
            return;
        }
        try {
            $this->providers->get($meeting->provider)->updateMeeting($meeting->meeting_id, $this->lessonTopic($lesson), $lesson->live_starts_at, $this->lessonDuration($lesson));
        } catch (\Throwable $e) {
            Log::warning('LiveClass : mise à jour de réunion impossible', ['lecon' => $lesson->id, 'erreur' => $e->getMessage()]);
        }
    }

    /** Annule la réunion d'une leçon chez le prestataire (le lien de la leçon est conservé par l'appelant). */
    public function cancelLesson(CourseLesson $lesson): void
    {
        $meeting = LiveMeeting::query()->where('course_lesson_id', $lesson->id)->first();
        if ($meeting === null) {
            return;
        }
        try {
            $this->providers->get($meeting->provider)->cancelMeeting($meeting->meeting_id);
        } catch (\Throwable $e) {
            Log::warning('LiveClass : annulation de réunion impossible', ['lecon' => $lesson->id, 'erreur' => $e->getMessage()]);
        }
        $meeting->delete();
    }

    private function lessonTopic(CourseLesson $lesson): string
    {
        return trim(($lesson->course()->value('title') ?: '').' - '.$lesson->title, ' -');
    }

    private function lessonDuration(CourseLesson $lesson): int
    {
        return max(1, (int) ($lesson->duration_minutes ?: CourseLesson::LIVE_DEFAULT_MINUTES));
    }

    private function create(CohortSession $session, Cohort $cohort, VideoProvider $provider): LiveMeeting
    {
        $data = $provider->createMeeting($this->topic($session, $cohort), $session->starts_at, $this->duration($session));
        $meeting = LiveMeeting::query()->create([
            'cohort_session_id' => $session->id,
            'provider' => $provider->key(),
            'meeting_id' => $data['id'],
            'passcode' => $data['password'] ?? null,
        ]);
        $session->forceFill(['meeting_url' => $data['join_url']])->save();

        return $meeting;
    }

    private function topic(CohortSession $session, Cohort $cohort): string
    {
        $programme = $cohort->relationLoaded('programme') ? $cohort->programme->title : $cohort->programme()->value('title');

        return trim(($programme ? $programme.' - ' : '').$cohort->name.' - Séance '.$session->number);
    }

    private function duration(CohortSession $session): int
    {
        return max(1, (int) $session->starts_at->diffInMinutes($session->ends_at));
    }
}
