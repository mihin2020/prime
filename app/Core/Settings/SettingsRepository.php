<?php

declare(strict_types=1);

namespace App\Core\Settings;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

/**
 * Lecture et écriture des paramètres, mis en cache de façon permanente
 * et vidés à l'enregistrement (PERF-01). Les valeurs de l'administration
 * priment sur les valeurs par défaut de config/prime.php.
 */
class SettingsRepository
{
    private const CACHE_KEY = 'settings.all';

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            return Setting::query()->get()->mapWithKeys(function (Setting $s): array {
                $value = $s->value['v'] ?? null;
                if ($s->is_secret && is_string($value) && $value !== '') {
                    $value = Crypt::decryptString($value);
                }

                return [$s->key => $value];
            })->all();
        });
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? config('prime.'.$key, $default);
    }

    public function set(string $key, mixed $value, string $group = 'general', bool $secret = false): void
    {
        if ($secret && is_string($value) && $value !== '') {
            $value = Crypt::encryptString($value);
        }

        Setting::query()->updateOrCreate(['key' => $key], [
            'group' => $group,
            'value' => ['v' => $value],
            'is_secret' => $secret,
        ]);
        Cache::forget(self::CACHE_KEY);
    }
}
