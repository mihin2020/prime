<?php

declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Modules\BaseModuleServiceProvider;
use App\Modules\Site\Http\Controllers\HomeController;
use App\Modules\Site\Support\FormGuard;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/**
 * Module Site institutionnel : accueils, pages, blog, FAQ, contact, devis, newsletter.
 */
class SiteServiceProvider extends BaseModuleServiceProvider
{
    protected string $slug = 'site';

    protected function bootModule(): void
    {
        // L'accueil est hors du middleware `module:site` : si le module est désactivé,
        // HomeController rend une page minimale au lieu d'une erreur 404.
        if (! $this->app->routesAreCached()) {
            Route::middleware('web')->get('/', HomeController::class)->name('home');
        }

        // Formulaires publics : 6 envois par minute et par adresse IP (FORM-05).
        RateLimiter::for('site-forms', fn (Request $request) => Limit::perMinute(6)->by('site-forms|'.$request->ip()));

        // Jeton anti-spam (heure d'affichage chiffrée) disponible pour tous les formulaires publics.
        Inertia::share('formGuard', fn () => FormGuard::token());
    }
}
