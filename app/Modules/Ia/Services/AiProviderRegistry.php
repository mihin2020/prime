<?php

declare(strict_types=1);

namespace App\Modules\Ia\Services;

use App\Modules\Ia\Services\Providers\AiProvider;
use App\Modules\Ia\Services\Providers\AnthropicProvider;
use App\Modules\Ia\Services\Providers\OpenAiCompatibleProvider;
use App\Modules\Ia\Services\Providers\SimulatedProvider;

/** Choisit le pilote : simulé tant que le pilote demandé n'est pas complètement configuré. */
class AiProviderRegistry
{
    public function __construct(private readonly AiSettings $settings) {}

    public function active(): AiProvider
    {
        $s = $this->settings;

        return match (true) {
            $s->driver() === 'anthropic' && $s->get('anthropic_key') !== null => new AnthropicProvider($s),
            $s->driver() === 'openai_compatible' && $s->get('openai_key') !== null && $s->get('openai_url') !== null && $s->get('openai_model') !== null => new OpenAiCompatibleProvider($s),
            default => new SimulatedProvider,
        };
    }
}
