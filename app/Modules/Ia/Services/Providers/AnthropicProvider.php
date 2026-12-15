<?php

declare(strict_types=1);

namespace App\Modules\Ia\Services\Providers;

use App\Modules\Ia\Services\AiSettings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/** API Messages d'Anthropic. */
class AnthropicProvider extends HttpProvider
{
    public const URL = 'https://api.anthropic.com/v1/messages';

    public const DEFAULT_MODEL = 'claude-sonnet-5-5';

    public function __construct(private readonly AiSettings $settings) {}

    public function key(): string
    {
        return 'anthropic';
    }

    public function label(): string
    {
        return 'Anthropic (Claude)';
    }

    public function generate(string $system, string $user, int $maxTokens, string $feature = ''): AiResult
    {
        $response = null;
        $error = null;
        try {
            $response = Http::withHeaders([
                'x-api-key' => (string) $this->settings->get('anthropic_key', ''),
                'anthropic-version' => '2023-06-01',
            ])->acceptJson()->timeout(45)->connectTimeout(10)->retry(1, 300, throw: false)->post(self::URL, [
                'model' => (string) $this->settings->get('anthropic_model', self::DEFAULT_MODEL),
                'max_tokens' => $maxTokens,
                'system' => $system,
                'messages' => [['role' => 'user', 'content' => $user]],
            ]);
        } catch (ConnectionException $e) {
            $error = $e;
        }
        $data = $this->check($response, $error)->json();

        $text = collect($data['content'] ?? [])->where('type', 'text')->pluck('text')->implode('');
        if (trim($text) === '') {
            throw $this->invalid();
        }

        return new AiResult($text, (int) ($data['usage']['input_tokens'] ?? 0), (int) ($data['usage']['output_tokens'] ?? 0));
    }
}
