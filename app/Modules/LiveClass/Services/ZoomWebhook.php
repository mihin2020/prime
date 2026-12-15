<?php

declare(strict_types=1);

namespace App\Modules\LiveClass\Services;

use App\Modules\LiveClass\Models\LiveEvent;
use App\Modules\LiveClass\Models\LiveMeeting;
use App\Modules\LiveClass\Models\LiveParticipant;
use App\Modules\Programmes\Enums\SessionStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Vérification de signature et traitement des événements Zoom. */
class ZoomWebhook
{
    public function __construct(
        private readonly LiveSettings $settings,
        private readonly VideoProviderRegistry $providers,
        private readonly AttendanceProcessor $attendance,
        private readonly RecordingSync $recordings,
    ) {}

    public function secret(): string
    {
        return (string) $this->settings->get('zoom_webhook_secret', '');
    }

    /** Signature `v0=` HMAC-SHA256 de « v0:{horodatage}:{corps} » ; horodatage à ±5 minutes. */
    public function validSignature(string $body, ?string $signature, ?string $timestamp): bool
    {
        $secret = $this->secret();
        if ($secret === '' || $signature === null || $timestamp === null || ! ctype_digit($timestamp)) {
            return false;
        }
        if (abs(time() - (int) $timestamp) > 300) {
            return false;
        }

        return hash_equals('v0='.hash_hmac('sha256', "v0:{$timestamp}:{$body}", $secret), $signature);
    }

    /** Réponse à `endpoint.url_validation`. @return array{plainToken: string, encryptedToken: string} */
    public function validationResponse(string $plainToken): array
    {
        return ['plainToken' => $plainToken, 'encryptedToken' => hash_hmac('sha256', $plainToken, $this->secret())];
    }

    /** Traite un événement déjà enregistré dans le journal. */
    public function handle(array $payload, LiveEvent $event): void
    {
        $object = $payload['payload']['object'] ?? [];
        $meeting = LiveMeeting::query()->with(['session', 'lesson'])->where('meeting_id', (string) ($object['id'] ?? ''))->first();
        if ($meeting === null) {
            $event->forceFill(['status' => 'ignored', 'processed_at' => now()])->save();

            return;
        }

        try {
            match ($event->type) {
                'meeting.ended' => $this->ended($meeting),
                'recording.completed' => $this->recordingCompleted($meeting, $object),
                'meeting.participant_joined' => $this->joined($meeting, $object['participant'] ?? []),
                'meeting.participant_left' => $this->left($meeting, $object['participant'] ?? []),
                default => null,
            };
            $event->forceFill(['status' => 'processed', 'processed_at' => now()])->save();
        } catch (\Throwable $e) {
            $event->forceFill(['status' => 'failed', 'error' => Str::limit($e->getMessage(), 500), 'processed_at' => now()])->save();
        }
    }

    public function ended(LiveMeeting $meeting): void
    {
        $meeting->forceFill(['ended_at' => now()])->save();
        if ($meeting->session !== null && $meeting->session->status === SessionStatus::Scheduled) {
            $meeting->session->forceFill(['status' => SessionStatus::Completed])->save();
        }
        $this->processAttendance($meeting);
    }

    /** Relève les participants chez le prestataire et calcule la présence. @return array{present: int, absent: int, pending: int} */
    public function processAttendance(LiveMeeting $meeting): array
    {
        $participants = $this->providers->get($meeting->provider)->participants($meeting->meeting_id);
        $stats = $meeting->lesson !== null
            ? $this->attendance->processLesson($meeting->lesson, $participants)
            : $this->attendance->process($meeting->session, $participants);
        $meeting->forceFill(['attendance_processed_at' => now()])->save();

        return $stats;
    }

    private function recordingCompleted(LiveMeeting $meeting, array $object): void
    {
        $url = $object['share_url'] ?? null;
        if (is_string($url) && str_starts_with($url, 'https://')) {
            $this->recordings->apply($meeting, $url);

            return;
        }
        $this->recordings->sync($meeting);
    }

    private function joined(LiveMeeting $meeting, array $p): void
    {
        $row = $this->row($meeting, $p);
        if ($row !== null && ! empty($p['join_time'])) {
            $join = Carbon::parse($p['join_time']);
            $row->first_join_at = $row->first_join_at === null || $join->lt($row->first_join_at) ? $join : $row->first_join_at;
            $row->save();
        }
    }

    private function left(LiveMeeting $meeting, array $p): void
    {
        $row = $this->row($meeting, $p);
        if ($row === null) {
            return;
        }
        if (! empty($p['join_time']) && ! empty($p['leave_time'])) {
            $row->minutes += (int) round(Carbon::parse($p['join_time'])->diffInSeconds(Carbon::parse($p['leave_time'])) / 60);
        }
        if (! empty($p['leave_time'])) {
            $row->last_leave_at = Carbon::parse($p['leave_time']);
        }
        $row->save();
    }

    private function row(LiveMeeting $meeting, array $p): ?LiveParticipant
    {
        $email = ! empty($p['email']) ? Str::lower(trim((string) $p['email'])) : null;
        $name = isset($p['user_name']) ? trim((string) $p['user_name']) : null;
        $identity = $email ?? 'nom:'.Str::of(Str::ascii((string) $name))->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->trim();
        if ($identity === 'nom:') {
            return null;
        }

        return LiveParticipant::query()->firstOrCreate(
            ($meeting->course_lesson_id !== null ? ['course_lesson_id' => $meeting->course_lesson_id] : ['cohort_session_id' => $meeting->cohort_session_id]) + ['identity' => $identity],
            ['name' => $name, 'email' => $email, 'minutes' => 0, 'status' => LiveParticipant::PENDING],
        );
    }
}
