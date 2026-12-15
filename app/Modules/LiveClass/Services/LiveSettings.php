<?php

declare(strict_types=1);

namespace App\Modules\LiveClass\Services;

use App\Core\Settings\SettingsRepository;

/** Réglages du module (préfixe « liveclass. »). Les secrets sont chiffrés par SettingsRepository. */
class LiveSettings
{
    public const SECRET_KEYS = ['zoom_client_secret', 'zoom_webhook_secret', 'google_client_secret', 'google_refresh_token'];

    public function __construct(private readonly SettingsRepository $settings) {}

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->settings->get('liveclass.'.$key, $default);

        return ($value === '' || $value === null) ? $default : $value;
    }

    public function set(string $key, mixed $value): void
    {
        $this->settings->set('liveclass.'.$key, $value, 'liveclass', in_array($key, self::SECRET_KEYS, true));
    }

    /** Pilote demandé ; « simulated » tant que Zoom n'est pas configuré (voir VideoProviderRegistry). */
    public function driver(): string
    {
        return (string) $this->get('driver', 'simulated');
    }

    public function thresholdPercent(): int
    {
        return max(1, min(100, (int) $this->get('presence_threshold', 70)));
    }

    public function autoCreate(): bool
    {
        return (bool) $this->get('auto_create', false);
    }

    /** Dernière partie visible d'un secret (jamais la valeur entière). */
    public function mask(string $key): ?string
    {
        $value = (string) $this->get($key, '');

        return $value === '' ? null : '••••'.substr($value, -4);
    }
}
