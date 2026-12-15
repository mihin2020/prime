<?php

declare(strict_types=1);

namespace App\Modules\Constructeur;

use App\Core\Modules\BaseModuleServiceProvider;
use App\Core\Modules\ModuleRegistry;
use App\Modules\Constructeur\Support\BuilderState;
use App\Modules\Constructeur\Support\MenuStore;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Inertia;

/**
 * Module Constructeur de pages : pages à blocs, formulaires, menus, médiathèque, redirections, plan du site.
 */
class ConstructeurServiceProvider extends BaseModuleServiceProvider
{
    protected string $slug = 'constructeur';

    protected function bootModule(): void
    {
        // Formulaires personnalisés : 6 envois par minute et par adresse IP et formulaire (FORM-05).
        RateLimiter::for('builder-forms', fn (Request $request) => Limit::perMinute(6)->by('builder-forms|'.$request->ip().'|'.(is_object($f = $request->route('form')) ? $f->ulid : $f)));

        // Menus partagés : le composant SiteHeader/SiteFooter pourra les lire via la prop `menus`.
        Inertia::share('menus', fn () => $this->app->make(ModuleRegistry::class)->enabled($this->slug)
            ? MenuStore::all()
            : ['main' => [], 'footer' => []]);

        // Personnalisations de la page affichée (contenu, en-tête, pied de page).
        Inertia::share('builder', fn () => $this->app->make(ModuleRegistry::class)->enabled($this->slug)
            ? $this->app->make(BuilderState::class)->for($this->app->make('request'))
            : null);
    }
}
