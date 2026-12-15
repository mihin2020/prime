<?php

declare(strict_types=1);

namespace App\Modules\LiveClass\Services\Providers;

use App\Modules\LiveClass\Services\LiveSettings;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Pilote Zoom : application « Server-to-Server OAuth » (jeton account_credentials). */
class ZoomProvider implements VideoProvider
{
    private const TOKEN_URL = 'https://zoom.us/oauth/token';

    private const API = 'https://api.zoom.us/v2';

    public function __construct(private readonly LiveSettings $settings) {}

    public function key(): string
    {
        return 'zoom';
    }

    public function label(): string
    {
        return 'Zoom';
    }

    public function isConfigured(): bool
    {
        return $this->settings->get('zoom_account_id') && $this->settings->get('zoom_client_id') && $this->settings->get('zoom_client_secret');
    }

    public function createMeeting(string $topic, CarbonInterface $startsAt, int $durationMinutes): array
    {
        $data = $this->api()->post(self::API.'/users/me/meetings', [
            'topic' => mb_substr($topic, 0, 200),
            'type' => 2,
            'start_time' => $startsAt->copy()->utc()->format('Y-m-d\TH:i:s\Z'),
            'duration' => $durationMinutes,
            'timezone' => 'UTC',
            'settings' => [
                'waiting_room' => true,
                'join_before_host' => false,
                'participant_video' => false,
                'auto_recording' => 'cloud',
                'meeting_authentication' => false,
            ],
        ])->throw()->json();

        return ['id' => (string) $data['id'], 'join_url' => (string) $data['join_url'], 'password' => $data['password'] ?? null];
    }

    public function updateMeeting(string $meetingId, string $topic, CarbonInterface $startsAt, int $durationMinutes): void
    {
        $this->api()->patch(self::API.'/meetings/'.$meetingId, [
            'topic' => mb_substr($topic, 0, 200),
            'start_time' => $startsAt->copy()->utc()->format('Y-m-d\TH:i:s\Z'),
            'duration' => $durationMinutes,
            'timezone' => 'UTC',
        ])->throw();
    }

    public function cancelMeeting(string $meetingId): void
    {
        $response = $this->api()->delete(self::API.'/meetings/'.$meetingId);
        if ($response->status() !== 404) {
            $response->throw();
        }
    }

    public function participants(string $meetingId): array
    {
        $rows = [];
        $next = null;
        do {
            $query = ['page_size' => 300] + ($next ? ['next_page_token' => $next] : []);
            $data = $this->api()->get(self::API.'/report/meetings/'.$meetingId.'/participants', $query)->throw()->json();
            foreach ($data['participants'] ?? [] as $p) {
                $rows[] = [
                    'name' => $p['name'] ?? null,
                    'email' => ($p['user_email'] ?? '') !== '' ? $p['user_email'] : null,
                    'join_time' => $p['join_time'] ?? null,
                    'leave_time' => $p['leave_time'] ?? null,
                    'minutes' => (int) round(((int) ($p['duration'] ?? 0)) / 60),
                ];
            }
            $next = ($data['next_page_token'] ?? '') ?: null;
        } while ($next !== null);

        return $rows;
    }

    public function recordings(string $meetingId): array
    {
        $response = $this->api()->get(self::API.'/meetings/'.$meetingId.'/recordings');
        if ($response->status() === 404) {
            return []; // enregistrement pas encore disponible
        }
        $data = $response->throw()->json();
        $url = $data['share_url'] ?? null;
        if (! $url) {
            foreach ($data['recording_files'] ?? [] as $file) {
                if (($file['file_type'] ?? '') === 'MP4' && ! empty($file['play_url'])) {
                    $url = $file['play_url'];
                    break;
                }
            }
        }

        return $url ? [['url' => (string) $url, 'duration_minutes' => isset($data['duration']) ? (int) $data['duration'] : null]] : [];
    }

    public function testConnection(): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'message' => 'Identifiants Zoom incomplets (compte, client et secret).'];
        }
        try {
            Cache::forget($this->tokenKey());
            $this->token();
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Connexion refusée par Zoom : '.$this->reason($e)];
        }

        return ['ok' => true, 'message' => 'Connexion à Zoom réussie.'];
    }

    private function api(): PendingRequest
    {
        return Http::withToken($this->token())->acceptJson()->timeout(20);
    }

    private function token(): string
    {
        return Cache::remember($this->tokenKey(), now()->addMinutes(50), function (): string {
            $response = Http::asForm()->timeout(20)
                ->withBasicAuth((string) $this->settings->get('zoom_client_id'), (string) $this->settings->get('zoom_client_secret'))
                ->post(self::TOKEN_URL, ['grant_type' => 'account_credentials', 'account_id' => (string) $this->settings->get('zoom_account_id')]);
            $token = $response->throw()->json('access_token');
            if (! is_string($token) || $token === '') {
                throw new RuntimeException('Jeton Zoom absent de la réponse.');
            }

            return $token;
        });
    }

    private function tokenKey(): string
    {
        return 'liveclass.zoom.token.'.md5((string) $this->settings->get('zoom_account_id').(string) $this->settings->get('zoom_client_id'));
    }

    private function reason(\Throwable $e): string
    {
        return $e instanceof RequestException ? 'HTTP '.$e->response->status() : $e->getMessage();
    }
}
