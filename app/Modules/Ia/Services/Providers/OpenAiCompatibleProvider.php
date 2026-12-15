<?php

declare(strict_types=1);

namespace App\Modules\Ia\Services\Providers;

use App\Modules\Ia\Services\AiSettings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/** Toute API « chat completions » compatible OpenAI (URL de base, clé et modèle configurables). */
class OpenAiCompatibleProvider extends HttpProvider
{
    public function __construct(private readonly AiSettings $settings) {}

    public function key(): string
    {
        return 'openai_compatible';
    }

    public function label(): string
    {
        return 'Compatible OpenAI';
    }

    public function generate(string $system, string $user, int $maxTokens, string $feature = ''): AiResult
    {
        $url = rtrim((string) $this->settings->get('openai_url', ''), '/').'/chat/completions';
        $response = null;
        $error = null;
        try {
            $response = Http::withToken((string) $this->settings->get('openai_key', ''))
                ->acceptJson()->timeout(45)->connectTimeout(10)->retry(1, 300, throw: false)->post($url, [
                    'model' => (string) $this->settings->get('openai_model', ''),
                    'max_tokens' => $maxTokens,
                    'messages' => [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $user]],
                ]);
        } catch (ConnectionException $e) {
            $error = $e;
        }
        $data = $this->check($response, $error)->json();

        $text = (string) ($data['choices'][0]['message']['content'] ?? '');
        if (trim($text) === '') {
            throw $this->invalid();
        }

        return new AiResult($text, (int) ($data['usage']['prompt_tokens'] ?? 0), (int) ($data['usage']['completion_tokens'] ?? 0));
    }
}
