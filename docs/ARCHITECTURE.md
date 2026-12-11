# PRIME RISE ACADEMY — Architecture et conventions

Ce document fixe les règles communes à tous les développements (humains et agents).
Sources de vérité : `docs/cdc-v1.1.txt` (cahier des charges v1.1) et `docs/maquettes/*.dc.html` (75 maquettes, feuille `prime.css`, `logo.png`).

## 1. Pile

- Laravel 13 (PHP 8.4+, testé en local sur PHP 8.5), MySQL 8 (Laragon, base `prime`), base de test `prime_test`.
- Inertia 3 + Vue 3.5 (`<script setup lang="ts">`), Vite, Tailwind CSS 4 (jetons dans `resources/css/app.css` via `@theme`).
- Authentification : Laravel Fortify (2FA TOTP). Rôles et permissions : spatie/laravel-permission. Journal : spatie/laravel-activitylog. Textes traduisibles : spatie/laravel-translatable. Filtrage HTML : stevebauman/purify.
- Routes côté front : Ziggy (`route('nom')`).
- Tests : Pest.

## 2. Monolithe modulaire (CDC §14)

```
app/Modules/<Module>/
  module.json            nom, slug, version, description, dépendances
  <Module>ServiceProvider.php
  Models/  Http/Controllers/  Http/Requests/  Policies/  Actions/  Events/  Listeners/  Jobs/  Enums/
  Database/Migrations/   Database/Seeders/
  routes/web.php         (chargé avec le middleware `module:<slug>`)
  permissions.php        catalogue de permissions du module (module.ressource.action)
resources/js/pages/<Espace>/<Module>/...   pages Inertia (Public, Admin, Organisation, Formateur, Apprenant, Auth)
tests/Feature/<Module>/...
```

- Le socle (`app/Core`) est toujours actif : utilisateurs, rôles, paramètres, modules, audit, médias.
- La table `modules` (slug, enabled) pilote l'activation. Le middleware `module:<slug>` renvoie 404 si le module est désactivé.
- Un module ne dépend d'un autre que par événements ou contrats d'interface (MOD-09).
- Chaque module enregistre ses migrations, routes et permissions dans son ServiceProvider (voir `app/Core/Modules/BaseModuleServiceProvider.php`).

## 3. Données (CDC §18)

- Clé primaire entière interne + colonne `ulid` publique (trait `App\Core\Concerns\HasPublicUlid`, clé de route = ulid). Jamais d'id séquentiel dans une URL.
- Montants en **entiers FCFA (XOF)**, colonne `*_amount` ou `price`, + `currency` char(3) défaut `XOF`. Affichage : `formatFcfa()` (front) → « 250 000 FCFA ».
- Textes traduisibles en JSON (`HasTranslations`), français par défaut.
- `softDeletes` pour les objets à corbeille (cours, organisations, utilisateurs, pages).
- Index sur les clés étrangères, slugs et statuts. Statuts en Enum PHP (`string` backed).
- Fuseau : `Africa/Ouagadougou` (UTC+0).

## 4. Sécurité (CDC §20)

- Toute route d'espace : `auth` + `verified` + permission (`can:` ou Policy). Refus par défaut.
- Form Request pour toute entrée ; `$fillable` explicite ; jamais `role`, `is_admin`, `guard`, `tenant_id` en affectation de masse.
- Aucun `v-html` sauf sur du contenu passé par Purify côté serveur.
- Prix toujours recalculés côté serveur. Inscription aux cours uniquement après confirmation de paiement par webhook vérifié (HMAC, idempotence).
- Mots de passe : 12 caractères minimum.

## 5. Front

- Mises en page : `PublicLayout.vue` (barre supérieure, en-tête, pied, bouton WhatsApp flottant), `AppLayout.vue` (menu latéral marine #061E3A + barre supérieure, selon le rôle), `AuthLayout.vue`.
- Composants UI dans `resources/js/components/ui/` : `Btn`, `Card`, `Chip`, `Field`, `Input`, `Select`, `Textarea`, `Kpi`, `Tabs`, `Modal`, `Toast`, `ProgressBar`, `Table`, `Icon` (Lucide). Reprendre les classes et couleurs de `docs/maquettes/prime.css`.
- Police Poppins auto-hébergée (`@fontsource/poppins`), pas de Google Fonts.
- Icônes : `lucide-vue-next`. Pas d'émojis.
- Textes en français, contenus réalistes PRIME RISE (CDC §2), pas de lorem ipsum.
- Chaque page reproduit la maquette correspondante (`docs/maquettes/<Nom>.dc.html`) : structure, couleurs, espacements. Les liens `X.dc.html` des maquettes indiquent la navigation.

## 6. Rôles (CDC §4)

`super-admin`, `staff` (rôles personnalisés), `instructor` (formateur), `organization` (client B2B), `student` (apprenant), `mystery-visitor`.
Comptes de démonstration créés uniquement par le seeder `DemoSeeder` en local (jamais en production — EXC-02).

## 7. Commandes

- Serveur : `php artisan serve` (port 8000) + `npm run dev`.
- Tests : `php artisan test` (base `prime_test`).
- Style : `vendor/bin/pint --dirty`.
