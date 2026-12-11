# Règles communes aux agents de développement (lancement anticipé)

Plusieurs agents travaillent **en même temps dans le même dossier** `C:\Users\HP\Desktop\prime`. Ces règles évitent qu'ils se gênent.

## Avant de coder
1. Lire `docs/ARCHITECTURE.md` (conventions), puis les sections du CDC indiquées dans ta mission (`docs/cdc-v1.1.txt`, numéros de lignes fournis) et les maquettes citées (`docs/maquettes/<Nom>.dc.html` ; feuille de style des maquettes : `docs/maquettes/prime.css`).
2. Lire le socle existant : `app/Core/**` (modules, contrats `Purchasable`, `PurchasableResolver`, `PublicFeeds`, événements `OrderPaid`/`OrderRefunded`), `app/Models/User.php`, `resources/js/layouts/*.vue`, `resources/js/lib/*.ts`, `resources/js/css` (`resources/css/app.css` : classes `btn btn-navy|btn-gold|btn-ghost|btn-sm`, `card`, `soft`, `goldsoft`, `chip c-ok|c-err|c-warn|c-info|c-mute|c-gold`, `tag`, `lvl`, `field`, `input`, `select`, `textarea`, `help`, `err-t`, `check`, `tbl`, `kpi`, `tabs`, `bar`, `av`, `eyebrow`, `h2`, `sec`, `wrap`, `muted`, `stepdot`, couleurs Tailwind `navy`, `navy-900`, `navy-50`, `navy-100`, `gold`, `gold-700`, `gold-50`, `gold-100`, `ink`, `muted`, `line`, `soft`, `ok`, `err`…).
3. Un module existant n'est pas modifié par un autre agent.

## Périmètre d'écriture
- Tu écris **uniquement** dans les dossiers listés dans ta mission (ton module `app/Modules/<Nom>/`, tes dossiers de pages Vue, tes composants, tes tests `tests/Feature/<Nom>/`).
- Fichiers partagés **interdits** sauf mention contraire dans ta mission : `routes/web.php`, `app/Core/**`, `bootstrap/**`, `config/**`, `composer.json`, `package.json`, `resources/css/app.css`, `resources/js/app.ts`, `resources/js/lib/**`, `resources/js/layouts/**`, `database/seeders/DatabaseSeeder.php`, `DemoSeeder.php`, `tests/Pest.php`. Si tu as besoin d'un changement dans l'un d'eux, **décris-le précisément dans ton rapport final** (je l'intégrerai).
- **N'installe aucun paquet** (composer ou npm). Disponibles : Laravel 13, Inertia 3 (`inertiajs/inertia-laravel` 3.0, `@inertiajs/vue3` 3), Vue 3.5, Tailwind 4, Ziggy (`route()` global côté Vue), Fortify, spatie/laravel-permission, spatie/laravel-activitylog (`activity()`), spatie/laravel-translatable, stevebauman/purify (`Purify::clean()`), barryvdh/laravel-dompdf (`Pdf::loadView`), chillerlan/php-qrcode 6, lucide-vue-next, @vueuse/core, Pest 4.
- **Pas de commit git.**

## Module
- `app/Modules/<Nom>/module.json` : `{"name": "…", "slug": "…", "version": "1.0.0", "description": "…", "requires": [], "provider": "App\\Modules\\<Nom>\\<Nom>ServiceProvider"}` — le socle l'enregistre automatiquement.
- Le fournisseur étend `App\Core\Modules\BaseModuleServiceProvider` (`protected string $slug = '…';`) : migrations dans `Database/Migrations`, routes dans `routes/web.php` (déjà enveloppées par `web` + `module:<slug>` ; ajoute toi-même `auth`, `verified`, `role:` ou `can:` selon les routes), logique propre dans `bootModule()`.
- Permissions : `app/Modules/<Nom>/permissions.php` (tableau `'module.ressource.action' => 'Libellé'`), synchronisées par `php artisan prime:sync-permissions`.
- Données de démo : `app/Modules/<Nom>/Database/Seeders/<Nom>DemoSeeder.php` (namespace `App\Modules\<Nom>\Database\Seeders`), découvert automatiquement par `DemoSeeder` en local. Contenus réalistes tirés du CDC, jamais de lorem ipsum.
- Migrations : préfixe de date imposé dans ta mission (pour l'ordre d'exécution).
- Modèles : `HasPublicUlid` (colonne `ulid`), `$fillable` explicite, Enums PHP pour les statuts, montants en entiers FCFA, `Model::shouldBeStrict()` est actif (pas de lazy loading : utilise `with()`).
- Contrôleurs minces + Form Requests + Policies ou `can:` ; aucune donnée d'un autre utilisateur accessible (scoping côté serveur).

## Base de données (IMPORTANT : chaque agent a la sienne)
Toujours préfixer les commandes artisan par ta base, en PowerShell :
```
$env:DB_DATABASE='prime_<ta_base>'; php artisan migrate:fresh --seed
$env:DB_DATABASE='prime_<ta_base>'; php artisan test tests/Feature/<Nom>
```
Ne touche jamais aux bases `prime` et `prime_test`. Les migrations des autres agents peuvent apparaître pendant que tu travailles : si `migrate:fresh` échoue à cause d'une migration hors de ton module, relance un peu plus tard ou signale-le.

## Front
- Pages Inertia dans `resources/js/pages/<Espace>/<…>.vue`, `<script setup lang="ts">`, mises en page `PublicLayout` (`active`, `whatsappMessage`), `AppLayout` (`space`, `title`, `active` = clé du menu dans `resources/js/lib/navigation.ts`), `AuthLayout`.
- Helpers : `@/lib/format` (`formatFcfa`, `formatDate`, `formatTimeGmt`, `formatTimeLocal`, `whatsappLink`), `@/composables/useShared` (`user`, `site`, `can`, `hasRole`), types `@/types`.
- Reproduis fidèlement la maquette correspondante (structure, ordre des sections, couleurs, espacements) en Tailwind + classes ci-dessus. Responsive (mobile d'abord, 320 px), accessible (vrais `<button>`/`<a>`/`<label>`, contrastes, `aria-label` sur les boutons icônes, icônes `aria-hidden`). Icônes `lucide-vue-next`, jamais d'émoji. Pas de `v-html` sauf sur un contenu purifié côté serveur.
- Un lien vers une route d'un autre module : `route().has('nom') ? route('nom') : '#'`.
- **Ne lance pas `npm run build` ni `npm run dev`** (un seul build est fait à l'intégration). Vérifie tes types avec `npx vue-tsc --noEmit` et ignore les erreurs situées dans les fichiers des autres agents.

## Fin de mission
Ton rapport final (en français) contient : fichiers créés, routes (noms), tables, résultat des tests (commande et sortie), changements de fichiers partagés à intégrer, limites et points non faits. Sois factuel : n'annonce pas comme fait ce qui n'est pas testé.
