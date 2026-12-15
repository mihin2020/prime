<?php

declare(strict_types=1);

namespace App\Core\Modules;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Registre des modules : lit les manifestes app/Modules/<Nom>/module.json
 * et l'état d'activation stocké en base (table `modules`).
 */
class ModuleRegistry
{
    private const CACHE_KEY = 'modules.enabled';

    /** @var array<string, array<string, mixed>>|null */
    private ?array $manifests = null;

    /**
     * @return array<string, array<string, mixed>> manifestes indexés par slug
     */
    public function manifests(): array
    {
        if ($this->manifests !== null) {
            return $this->manifests;
        }

        $this->manifests = [];
        foreach (glob(app_path('Modules/*/module.json')) ?: [] as $file) {
            $data = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
            $data['path'] = dirname($file);
            $data['name_dir'] = basename(dirname($file));
            $data['requires'] ??= [];
            $data['core'] ??= false;
            $this->manifests[$data['slug']] = $data;
        }
        ksort($this->manifests);

        return $this->manifests;
    }

    /**
     * @return array<string, bool>
     */
    public function states(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            if (! Schema::hasTable('modules')) {
                return [];
            }

            return Module::query()->pluck('enabled', 'slug')->map(fn ($v) => (bool) $v)->all();
        });
    }

    public function enabled(string $slug): bool
    {
        $manifest = $this->manifests()[$slug] ?? null;
        if ($manifest === null) {
            return false;
        }
        if ($manifest['core']) {
            return true;
        }

        // Un module jamais enregistré est actif par défaut (premier déploiement).
        return $this->states()[$slug] ?? true;
    }

    /**
     * Noms des routes d'un module désactivé : le front retire ces liens des menus.
     *
     * @return list<string>
     */
    public function hiddenRoutes(): array
    {
        $off = array_map(fn (string $slug) => 'module:'.$slug, array_filter(array_keys($this->manifests()), fn (string $slug) => ! $this->enabled($slug)));
        if ($off === []) {
            return [];
        }

        $names = [];
        foreach (Route::getRoutes() as $route) {
            if ($route->getName() !== null && array_intersect($off, (array) $route->middleware()) !== []) {
                $names[] = $route->getName();
            }
        }

        return $names;
    }

    public function enable(string $slug): void
    {
        $manifest = $this->manifests()[$slug] ?? throw new RuntimeException("Module inconnu : {$slug}");
        foreach ($manifest['requires'] as $dependency) {
            if (! $this->enabled($dependency)) {
                throw new RuntimeException("Le module « {$manifest['name']} » nécessite le module « {$dependency} », qui est désactivé.");
            }
        }

        Module::query()->updateOrCreate(['slug' => $slug], [
            'enabled' => true,
            'version' => $manifest['version'] ?? null,
            'enabled_at' => now(),
        ]);
        $this->flush();
    }

    public function disable(string $slug): void
    {
        $manifest = $this->manifests()[$slug] ?? throw new RuntimeException("Module inconnu : {$slug}");
        if ($manifest['core']) {
            throw new RuntimeException('Le socle ne peut pas être désactivé.');
        }
        foreach ($this->manifests() as $other) {
            if ($other['slug'] !== $slug && in_array($slug, $other['requires'], true) && $this->enabled($other['slug'])) {
                throw new RuntimeException("Impossible de désactiver ce module : le module « {$other['name']} » en dépend.");
            }
        }

        Module::query()->updateOrCreate(['slug' => $slug], ['enabled' => false]);
        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
