<?php

declare(strict_types=1);

namespace App\Modules\LiveClass\Services;

use App\Modules\LiveClass\Services\Providers\GoogleMeetProvider;
use App\Modules\LiveClass\Services\Providers\SimulatedProvider;
use App\Modules\LiveClass\Services\Providers\VideoProvider;
use App\Modules\LiveClass\Services\Providers\ZoomProvider;

/** Registre des pilotes : le pilote actif retombe sur le simulateur tant que le pilote choisi (Zoom, Google Meet) n'est pas configuré. */
class VideoProviderRegistry
{
    public function __construct(private readonly LiveSettings $settings) {}

    /** @return array<string, VideoProvider> */
    public function all(): array
    {
        return ['zoom' => app(ZoomProvider::class), 'google_meet' => app(GoogleMeetProvider::class), 'simulated' => app(SimulatedProvider::class)];
    }

    public function get(string $key): VideoProvider
    {
        return $this->all()[$key] ?? app(SimulatedProvider::class);
    }

    public function active(): VideoProvider
    {
        $provider = $this->get($this->settings->driver());

        return $provider->isConfigured() ? $provider : app(SimulatedProvider::class);
    }
}
