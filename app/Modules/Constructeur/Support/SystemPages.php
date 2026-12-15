<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Support;

use App\Modules\Cours\Models\Course;
use App\Modules\Cours\Models\CourseBundle;
use App\Modules\Offres\Models\OfferItem;
use App\Modules\Offres\Models\Sector;
use App\Modules\Programmes\Models\Programme;
use App\Modules\Site\Models\Post;
use App\Modules\Site\Support\SiteContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Throwable;

/**
 * Pages existantes du site modifiables dans l'éditeur. Tant qu'une page n'y est pas publiée,
 * son affichage d'origine est conservé ; « Revenir à l'original » supprime la personnalisation.
 *
 * Une fiche (programme, cours, article…) est un modèle : la mise en page vaut pour toutes les fiches du même type.
 */
final class SystemPages
{
    public const REGIONS = ['header', 'footer'];

    /** route => [libellé, groupe] */
    private const PAGES = [
        'pages.about' => ['À propos', 'Pages'],
        'contact' => ['Contact', 'Pages'],
        'devis' => ['Demande de devis', 'Pages'],
        'faq' => ['Questions fréquentes', 'Pages'],
        'agenda' => ['Agenda', 'Pages'],
        'blog.index' => ['Blog', 'Pages'],
        'cours.index' => ['Cours en ligne', 'Catalogue'],
        'programmes.index' => ['Programmes certifiants', 'Catalogue'],
        'offres.index' => ['Offres et formules', 'Catalogue'],
        'services.index' => ['Services', 'Catalogue'],
        'abonnements.index' => ['Abonnements', 'Catalogue'],
        'cart.index' => ['Panier', 'Catalogue'],
        'certificates.verify.form' => ['Vérifier un certificat', 'Pages'],
        'programmes.show' => ['Fiche programme', 'Modèles de fiches'],
        'cours.show' => ['Fiche cours', 'Modèles de fiches'],
        'cours.bundles.show' => ['Fiche pack de cours', 'Modèles de fiches'],
        'services.show' => ['Fiche service', 'Modèles de fiches'],
        'secteurs.show' => ['Fiche secteur', 'Modèles de fiches'],
        'blog.show' => ['Article du blog', 'Modèles de fiches'],
        'pages.legal' => ['Mentions légales', 'Pages légales'],
        'pages.privacy' => ['Confidentialité', 'Pages légales'],
        'pages.terms' => ['Conditions de vente', 'Pages légales'],
        'pages.cookies' => ['Cookies', 'Pages légales'],
    ];

    /** @return array<string, array{label: string, group: string, url: string|null}> */
    public static function all(): array
    {
        $home = self::homeKey();
        $out = [
            $home => ['label' => 'Accueil', 'group' => 'Pages', 'url' => route('home')],
            'header' => ['label' => 'En-tête du site', 'group' => 'Toutes les pages', 'url' => route('home')],
            'footer' => ['label' => 'Pied de page du site', 'group' => 'Toutes les pages', 'url' => route('home')],
        ];
        foreach (self::PAGES as $name => [$label, $group]) {
            if (Route::has($name)) {
                $out[$name] = ['label' => $label, 'group' => $group, 'url' => self::sample($name)];
            }
        }

        return $out;
    }

    /** Clé de la page affichée par cette requête, ou null si elle n'est pas personnalisable. */
    public static function keyFor(Request $request): ?string
    {
        $name = $request->route()?->getName();

        return match (true) {
            $name === 'home' => self::homeKey(),
            $name === 'certificates.verify' => 'certificates.verify.form',
            is_string($name) && isset(self::PAGES[$name]) => $name,
            default => null,
        };
    }

    /** Chaque modèle d'accueil garde sa propre personnalisation. */
    public static function homeKey(): string
    {
        return 'home.'.app(SiteContent::class)->activeHome()->value;
    }

    public static function region(string $key): string
    {
        return in_array($key, self::REGIONS, true) ? $key : 'body';
    }

    /** Adresse d'exemple affichée dans l'éditeur ; null s'il n'existe encore aucune fiche de ce type. */
    private static function sample(string $name): ?string
    {
        try {
            $slug = match ($name) {
                'programmes.show' => Programme::query()->published()->value('slug'),
                'cours.show' => Course::query()->published()->value('slug'),
                'cours.bundles.show' => CourseBundle::query()->where('status', 'published')->value('slug'),
                'services.show' => OfferItem::query()->published()->value('slug'),
                'secteurs.show' => Sector::query()->published()->value('slug'),
                'blog.show' => Post::query()->published()->value('slug'),
                default => false,
            };

            return $slug === null ? null : route($name, $slug === false ? [] : [$slug]);
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }
}
