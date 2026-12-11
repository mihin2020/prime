<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Controllers;

use App\Core\Modules\ModuleRegistry;
use App\Http\Controllers\Controller;
use App\Modules\Site\Enums\HomeVariant;
use App\Modules\Site\Support\SiteContent;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Accueil public (HOME-01, HOME-02) : affiche le modèle choisi dans `active_home`.
 * La route `home` reste toujours disponible : si le module Site est désactivé,
 * une page d'accueil minimale (Public/Home) est rendue au lieu d'une erreur 404.
 */
class HomeController extends Controller
{
    public function __invoke(SiteContent $content, ModuleRegistry $modules): Response
    {
        if (! $modules->enabled('site')) {
            return Inertia::render('Public/Home');
        }

        $variant = $content->activeHome();

        return Inertia::render($variant->component(), $content->homeProps($variant));
    }

    /** Aperçu d'un modèle d'accueil par le personnel, avant activation. */
    public function preview(string $variant, SiteContent $content): Response
    {
        $home = HomeVariant::tryFrom($variant) ?? abort(404);

        return Inertia::render($home->component(), $content->homeProps($home, preview: true));
    }
}
