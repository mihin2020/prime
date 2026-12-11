<?php

declare(strict_types=1);

namespace App\Core\Contracts;

/**
 * Flux de données affichés par le site public (accueils, menus, pied de page).
 * Le module Site lit ces flux ; les modules Programmes et Offres les alimentent
 * en appelant PublicFeeds::provide() dans leur ServiceProvider. Un module
 * désactivé ne fournit rien : le site masque alors la section.
 *
 * Clés utilisées :
 *  - 'programmes.featured'   programmes certifiants mis en avant
 *  - 'cohorts.upcoming'      prochaines cohortes ou séances (agenda)
 *  - 'sectors.all'           secteurs publiés
 *  - 'formulas.featured'     formules mises en avant
 *  - 'services.featured'     services mis en avant
 */
class PublicFeeds
{
    /** @var array<string, callable(int): array<int, array<string, mixed>>> */
    private array $providers = [];

    /**
     * @param  callable(int): array<int, array<string, mixed>>  $provider  reçoit la limite, renvoie des tableaux sérialisables
     */
    public function provide(string $key, callable $provider): void
    {
        $this->providers[$key] = $provider;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function get(string $key, int $limit = 6): array
    {
        $provider = $this->providers[$key] ?? null;

        return $provider ? $provider($limit) : [];
    }

    public function has(string $key): bool
    {
        return isset($this->providers[$key]);
    }
}
