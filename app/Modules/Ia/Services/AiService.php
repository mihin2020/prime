<?php

declare(strict_types=1);

namespace App\Modules\Ia\Services;

use App\Models\User;
use App\Modules\Ia\Models\AiUsageLog;
use App\Modules\Ia\Services\Providers\AiException;
use App\Modules\Ia\Services\Providers\AiResult;

/** Point d'entrée unique : garde-fous (§20.9), appel du pilote, journal d'usage sans contenu. */
class AiService
{
    public function __construct(
        private readonly AiSettings $settings,
        private readonly AiProviderRegistry $registry,
        private readonly InputSanitizer $sanitizer,
    ) {}

    /** Le contenu est nettoyé, plafonné, puis transmis tel quel comme message utilisateur. */
    public function run(User $user, string $feature, string $content, ?string $context = null): AiResult
    {
        if (! $this->settings->enabled()) {
            throw new AiException('L’assistant IA est désactivé par l’administrateur.', 403, 'disabled');
        }
        if (! array_key_exists($feature, Features::LABELS) || ! $this->settings->featureEnabled($feature)) {
            throw new AiException('Cette fonctionnalité de l’assistant IA n’est pas activée.', 403, 'feature_disabled');
        }
        $clean = $this->sanitizer->clean($content);
        if ($clean === '') {
            throw new AiException('Saisissez un contenu à traiter.', 422, 'empty');
        }
        if (mb_strlen($clean) > $this->settings->maxInput()) {
            throw new AiException('Le contenu est trop long (maximum '.$this->settings->maxInput().' caractères).', 422, 'too_long');
        }
        if ($this->usedToday($user) >= $this->settings->dailyLimit($user)) {
            throw new AiException('Vous avez atteint votre limite quotidienne de requêtes IA. Réessayez demain.', 429, 'quota');
        }

        $message = $context === null ? $clean : '<contexte>
'.$this->sanitizer->clean($context).'
</contexte>

Question : '.$clean;
        $provider = $this->registry->active();
        try {
            $result = $provider->generate(Features::system($feature), $message, $this->settings->maxOutput(), $feature);
        } catch (AiException $e) {
            $this->log($user, $feature, $provider->key(), mb_strlen($clean), 0, 'error', $e->reason);
            throw $e;
        }
        $result = new AiResult(mb_substr($result->text, 0, $this->settings->maxOutput() * 6), $result->inputTokens, $result->outputTokens);
        $this->log($user, $feature, $provider->key(), $result->inputTokens ?: (int) ceil(mb_strlen($clean) / 4), $result->outputTokens ?: (int) ceil(mb_strlen($result->text) / 4), 'ok');

        return $result;
    }

    /** Ajuste le statut d'un appel dont la sortie a été rejetée (format invalide). */
    public function markInvalid(User $user, string $feature): void
    {
        AiUsageLog::query()->where('user_id', $user->id)->where('feature', $feature)->latest('id')->limit(1)->update(['status' => 'invalid', 'error_code' => 'invalid_format']);
    }

    public function usedToday(User $user): int
    {
        return AiUsageLog::query()->where('user_id', $user->id)->where('created_at', '>=', now()->startOfDay())->count();
    }

    public function remainingToday(User $user): int
    {
        return max(0, $this->settings->dailyLimit($user) - $this->usedToday($user));
    }

    private function log(User $user, string $feature, string $provider, int $in, int $out, string $status, ?string $code = null): void
    {
        AiUsageLog::query()->create([
            'user_id' => $user->id, 'feature' => $feature, 'provider' => $provider, 'input_tokens' => $in,
            'output_tokens' => $out, 'cost_fcfa' => $this->settings->cost($in, $out), 'status' => $status, 'error_code' => $code,
        ]);
    }
}
