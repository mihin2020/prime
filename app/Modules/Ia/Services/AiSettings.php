<?php

declare(strict_types=1);

namespace App\Modules\Ia\Services;

use App\Core\Settings\SettingsRepository;
use App\Models\User;

/** Réglages du module (préfixe « ia. »). Les clés d'API sont chiffrées par SettingsRepository. */
class AiSettings
{
    public const SECRET_KEYS = ['anthropic_key', 'openai_key'];

    public function __construct(private readonly SettingsRepository $settings) {}

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->settings->get('ia.'.$key, $default);

        return ($value === '' || $value === null) ? $default : $value;
    }

    public function set(string $key, mixed $value): void
    {
        $this->settings->set('ia.'.$key, $value, 'ia', in_array($key, self::SECRET_KEYS, true));
    }

    public function enabled(): bool
    {
        return (bool) $this->get('enabled', false);
    }

    public function driver(): string
    {
        return (string) $this->get('driver', 'simulated');
    }

    /** @return list<string> */
    public function features(): array
    {
        $f = $this->get('features', array_keys(Features::LABELS));

        return is_array($f) ? array_values($f) : [];
    }

    public function featureEnabled(string $feature): bool
    {
        return in_array($feature, $this->features(), true);
    }

    public function maxInput(): int
    {
        return max(200, (int) $this->get('max_input', 6000));
    }

    public function maxOutput(): int
    {
        return max(100, (int) $this->get('max_output', 1500));
    }

    /** Plafond quotidien de requêtes selon le rôle le plus favorable de l'utilisateur. */
    public function dailyLimit(User $user): int
    {
        $roles = $user->getRoleNames();
        $limits = [];
        if ($roles->contains('instructor')) {
            $limits[] = (int) $this->get('limit_instructor', 60);
        }
        if ($roles->contains('staff') || $roles->contains('super-admin')) {
            $limits[] = (int) $this->get('limit_staff', 100);
        }

        return max($limits ?: [(int) $this->get('limit_student', 20)]);
    }

    /** Coût estimé en FCFA pour un volume de jetons. */
    public function cost(int $in, int $out): int
    {
        return (int) ceil($in / 1000 * (float) $this->get('cost_in', 2) + $out / 1000 * (float) $this->get('cost_out', 10));
    }

    /** Fin visible d'une clé (jamais la valeur entière). */
    public function mask(string $key): ?string
    {
        $value = (string) $this->get($key, '');

        return $value === '' ? null : '••••'.substr($value, -4);
    }
}
