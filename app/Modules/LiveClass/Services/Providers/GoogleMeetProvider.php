<?php

declare(strict_types=1);

namespace App\Modules\LiveClass\Services\Providers;

use App\Modules\LiveClass\Services\LiveSettings;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Pilote Google Meet : la réunion est créée comme un événement de l'agenda Google (API Calendar),
 * la présence et les enregistrements viennent de l'API Google Meet (REST v2).
 *
 * Authentification : identifiants OAuth du compte organisateur (client + jeton d'actualisation).
 * Portées à autoriser : calendar.events, meetings.space.readonly.
 *
 * L'identifiant de réunion conservé est « {idÉvénement}|{codeMeet} » (le code sert à retrouver la
 * conférence, l'identifiant d'événement à la modifier ou l'annuler).
 *
 * Limite connue : Google ne fournit pas l'adresse e-mail des participants, seulement leur nom
 * affiché ; le rapprochement avec les inscrits se fait donc par nom (puis à la main si besoin).
 */
class GoogleMeetProvider implements VideoProvider
{
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const CALENDAR = 'https://www.googleapis.com/calendar/v3';

    private const MEET = 'https://meet.googleapis.com/v2';

    public function __construct(private readonly LiveSettings $settings) {}

    public function key(): string
    {
        return 'google_meet';
    }

    public function label(): string
    {
        return 'Google Meet';
    }

    public function isConfigured(): bool
    {
        return $this->settings->get('google_client_id') && $this->settings->get('google_client_secret') && $this->settings->get('google_refresh_token');
    }

    public function createMeeting(string $topic, CarbonInterface $startsAt, int $durationMinutes): array
    {
        $data = $this->calendar()->post(self::CALENDAR.'/calendars/primary/events?conferenceDataVersion=1', [
            'summary' => mb_substr($topic, 0, 200),
            'start' => ['dateTime' => $startsAt->copy()->utc()->format('Y-m-d\TH:i:s\Z'), 'timeZone' => 'UTC'],
            'end' => ['dateTime' => $startsAt->copy()->utc()->addMinutes($durationMinutes)->format('Y-m-d\TH:i:s\Z'), 'timeZone' => 'UTC'],
            'conferenceData' => ['createRequest' => ['requestId' => (string) Str::uuid(), 'conferenceSolutionKey' => ['type' => 'hangoutsMeet']]],
            'guestsCanModify' => false,
        ])->throw()->json();

        $link = $data['hangoutLink'] ?? null;
        $code = $data['conferenceData']['conferenceId'] ?? ($link ? basename((string) parse_url($link, PHP_URL_PATH)) : null);
        if (! $link || ! $code) {
            throw new RuntimeException('Google n’a pas renvoyé de lien Meet pour l’événement.');
        }

        return ['id' => $data['id'].'|'.$code, 'join_url' => (string) $link, 'password' => null];
    }

    public function updateMeeting(string $meetingId, string $topic, CarbonInterface $startsAt, int $durationMinutes): void
    {
        $this->calendar()->patch(self::CALENDAR.'/calendars/primary/events/'.$this->eventId($meetingId), [
            'summary' => mb_substr($topic, 0, 200),
            'start' => ['dateTime' => $startsAt->copy()->utc()->format('Y-m-d\TH:i:s\Z'), 'timeZone' => 'UTC'],
            'end' => ['dateTime' => $startsAt->copy()->utc()->addMinutes($durationMinutes)->format('Y-m-d\TH:i:s\Z'), 'timeZone' => 'UTC'],
        ])->throw();
    }

    public function cancelMeeting(string $meetingId): void
    {
        $response = $this->calendar()->delete(self::CALENDAR.'/calendars/primary/events/'.$this->eventId($meetingId));
        if (! in_array($response->status(), [404, 410], true)) {
            $response->throw();
        }
    }

    public function participants(string $meetingId): array
    {
        $rows = [];
        foreach ($this->records($meetingId) as $record) {
            $next = null;
            do {
                $data = $this->api()->get(self::MEET.'/'.$record.'/participants', ['pageSize' => 250] + ($next ? ['pageToken' => $next] : []))->throw()->json();
                foreach ($data['participants'] ?? [] as $p) {
                    $who = $p['signedinUser'] ?? $p['anonymousUser'] ?? $p['phoneUser'] ?? [];
                    [$minutes, $first, $last] = $this->sessions($p['name']);
                    $rows[] = [
                        'name' => $who['displayName'] ?? null,
                        'email' => null,
                        'join_time' => $first ?? ($p['earliestStartTime'] ?? null),
                        'leave_time' => $last ?? ($p['latestEndTime'] ?? null),
                        'minutes' => $minutes,
                    ];
                }
                $next = ($data['nextPageToken'] ?? '') ?: null;
            } while ($next !== null);
        }

        return $rows;
    }

    public function recordings(string $meetingId): array
    {
        $found = [];
        foreach ($this->records($meetingId) as $record) {
            $response = $this->api()->get(self::MEET.'/'.$record.'/recordings');
            if ($response->status() === 404) {
                continue;
            }
            foreach ($response->throw()->json('recordings') ?? [] as $r) {
                $url = $r['driveDestination']['exportUri'] ?? null;
                if (($r['state'] ?? '') === 'FILE_GENERATED' && $url) {
                    $found[] = ['url' => (string) $url, 'duration_minutes' => null];
                }
            }
        }

        return $found;
    }

    public function testConnection(): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'message' => 'Identifiants Google incomplets (client, secret et jeton d’actualisation).'];
        }
        try {
            Cache::forget($this->tokenKey());
            $this->calendar()->get(self::CALENDAR.'/calendars/primary')->throw();
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Connexion refusée par Google : '.($e instanceof RequestException ? 'HTTP '.$e->response->status() : $e->getMessage())];
        }

        return ['ok' => true, 'message' => 'Connexion à Google Agenda réussie. La présence et les enregistrements demandent aussi la portée « meetings.space.readonly » et un compte Google Workspace.'];
    }

    private function eventId(string $meetingId): string
    {
        return explode('|', $meetingId, 2)[0];
    }

    private function code(string $meetingId): string
    {
        return explode('|', $meetingId, 2)[1] ?? $meetingId;
    }

    /** @return list<string> noms « conferenceRecords/… » de la réunion (une réunion peut en avoir plusieurs). */
    private function records(string $meetingId): array
    {
        $data = $this->api()->get(self::MEET.'/conferenceRecords', ['filter' => 'space.meeting_code = "'.$this->code($meetingId).'"'])->throw()->json();

        return array_values(array_filter(array_map(fn ($r) => $r['name'] ?? null, $data['conferenceRecords'] ?? [])));
    }

    /** @return array{0: int, 1: ?string, 2: ?string} minutes cumulées, première arrivée, dernier départ */
    private function sessions(string $participant): array
    {
        $seconds = 0;
        $first = $last = null;
        $next = null;
        do {
            $data = $this->api()->get(self::MEET.'/'.$participant.'/participantSessions', ['pageSize' => 250] + ($next ? ['pageToken' => $next] : []))->throw()->json();
            foreach ($data['participantSessions'] ?? [] as $s) {
                if (empty($s['startTime']) || empty($s['endTime'])) {
                    continue;
                }
                $start = Carbon::parse($s['startTime']);
                $end = Carbon::parse($s['endTime']);
                $seconds += max(0, $start->diffInSeconds($end));
                $first = $first === null || $start->lt($first) ? $start : $first;
                $last = $last === null || $end->gt($last) ? $end : $last;
            }
            $next = ($data['nextPageToken'] ?? '') ?: null;
        } while ($next !== null);

        return [(int) round($seconds / 60), $first?->toIso8601String(), $last?->toIso8601String()];
    }

    private function calendar(): PendingRequest
    {
        return $this->api();
    }

    private function api(): PendingRequest
    {
        return Http::withToken($this->token())->acceptJson()->timeout(20);
    }

    private function token(): string
    {
        return Cache::remember($this->tokenKey(), now()->addMinutes(50), function (): string {
            $token = Http::asForm()->timeout(20)->post(self::TOKEN_URL, [
                'client_id' => (string) $this->settings->get('google_client_id'),
                'client_secret' => (string) $this->settings->get('google_client_secret'),
                'refresh_token' => (string) $this->settings->get('google_refresh_token'),
                'grant_type' => 'refresh_token',
            ])->throw()->json('access_token');
            if (! is_string($token) || $token === '') {
                throw new RuntimeException('Jeton Google absent de la réponse.');
            }

            return $token;
        });
    }

    private function tokenKey(): string
    {
        return 'liveclass.google.token.'.md5((string) $this->settings->get('google_client_id').(string) $this->settings->get('google_refresh_token'));
    }
}
