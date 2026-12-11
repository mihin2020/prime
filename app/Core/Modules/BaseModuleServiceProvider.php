<?php

declare(strict_types=1);

namespace App\Core\Modules;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ReflectionClass;

/**
 * Fournisseur de base d'un module : charge ses migrations et ses routes
 * (protégées par le middleware `module:<slug>`).
 *
 * Un module déclare : protected string $slug = 'lms';
 * Ses routes web : app/Modules/<Nom>/routes/web.php
 * Ses migrations : app/Modules/<Nom>/Database/Migrations
 * Ses permissions : app/Modules/<Nom>/permissions.php (tableau ['permission' => 'libellé'])
 */
abstract class BaseModuleServiceProvider extends ServiceProvider
{
    protected string $slug;

    protected function modulePath(string $path = ''): string
    {
        $dir = dirname((new ReflectionClass($this))->getFileName());

        return $path === '' ? $dir : $dir.DIRECTORY_SEPARATOR.$path;
    }

    public function boot(): void
    {
        if (is_dir($this->modulePath('Database/Migrations'))) {
            $this->loadMigrationsFrom($this->modulePath('Database/Migrations'));
        }

        if (! $this->app->routesAreCached() && is_file($this->modulePath('routes/web.php'))) {
            Route::middleware(['web', 'module:'.$this->slug])
                ->group($this->modulePath('routes/web.php'));
        }

        $this->bootModule();
    }

    protected function bootModule(): void {}
}
