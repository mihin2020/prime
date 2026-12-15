<?php

declare(strict_types=1);

namespace App\Modules\LiveClass\Services\Providers;

use Carbon\CarbonInterface;

/** Contrat d'un prestataire de visioconférence (LIVE-01). */
interface VideoProvider
{
    /** Identifiant court du pilote (« zoom », « simulated »). */
    public function key(): string;

    public function label(): string;

    /** Vrai si le pilote a ce qu'il faut pour fonctionner (identifiants renseignés). */
    public function isConfigured(): bool;

    /** @return array{id: string, join_url: string, password: ?string} */
    public function createMeeting(string $topic, CarbonInterface $startsAt, int $durationMinutes): array;

    public function updateMeeting(string $meetingId, string $topic, CarbonInterface $startsAt, int $durationMinutes): void;

    public function cancelMeeting(string $meetingId): void;

    /** @return list<array{name: ?string, email: ?string, join_time: ?string, leave_time: ?string, minutes: int}> */
    public function participants(string $meetingId): array;

    /** @return list<array{url: string, duration_minutes: ?int}> */
    public function recordings(string $meetingId): array;

    /** @return array{ok: bool, message: string} */
    public function testConnection(): array;
}
