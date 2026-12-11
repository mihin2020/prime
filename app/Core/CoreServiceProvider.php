<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Contracts\PublicFeeds;
use App\Core\Contracts\PurchasableResolver;
use App\Core\Modules\EnsureModuleEnabled;
use App\Core\Modules\ModuleRegistry;
use App\Core\Settings\SettingsRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ModuleRegistry::class);
        $this->app->singleton(SettingsRepository::class);
        $this->app->singleton(PurchasableResolver::class);
        $this->app->singleton(PublicFeeds::class);

        // Chaque module déclare son fournisseur dans module.json ("provider").
        foreach ($this->app->make(ModuleRegistry::class)->manifests() as $manifest) {
            if (! empty($manifest['provider']) && class_exists($manifest['provider'])) {
                $this->app->register($manifest['provider']);
            }
        }
    }

    public function boot(Router $router): void
    {
        $router->aliasMiddleware('module', EnsureModuleEnabled::class);

        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');

        // Détection des requêtes N+1 et des attributs inconnus en développement (PERF-03).
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
