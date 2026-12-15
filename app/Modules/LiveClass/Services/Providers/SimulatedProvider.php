<?php

declare(strict_types=1);

namespace App\Modules\LiveClass\Services\Providers;

use Carbon\CarbonInterface;

/** Pilote de démonstration : aucun appel réseau, données factices déterministes. */
class SimulatedProvider implements VideoProvider
{
    public function key(): string
    {
        return 'simulated';
    }

    public function label(): string
    {
        return 'Simulateur (démonstration)';
    }

    public function isConfigured(): bool
    {
        return true;
    }

    public function createMeeting(string $topic, CarbonInterface $startsAt, int $durationMinutes): array
    {
        $id = (string) random_int(81_000_000_000, 89_999_999_999);

        return ['id' => $id, 'join_url' => 'https://simulateur.prime-rise.test/reunion/'.$id, 'password' => substr(md5($id), 0, 8)];
    }

    public function updateMeeting(string $meetingId, string $topic, CarbonInterface $startsAt, int $durationMinutes): void {}

    public function cancelMeeting(string $meetingId): void {}

    public function participants(string $meetingId): array
    {
        return [
            ['name' => 'Apprenant démo', 'email' => 'apprenant@prime.test', 'join_time' => '2027-01-11T19:00:00Z', 'leave_time' => '2027-01-11T19:58:00Z', 'minutes' => 58],
            ['name' => 'Invité sans compte', 'email' => null, 'join_time' => '2027-01-11T19:10:00Z', 'leave_time' => '2027-01-11T19:30:00Z', 'minutes' => 20],
        ];
    }

    public function recordings(string $meetingId): array
    {
        return [['url' => 'https://simulateur.prime-rise.test/enregistrement/'.$meetingId, 'duration_minutes' => 60]];
    }

    public function testConnection(): array
    {
        return ['ok' => true, 'message' => 'Simulateur actif : aucun appel réseau n’est effectué.'];
    }
}
