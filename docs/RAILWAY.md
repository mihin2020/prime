# Déployer PRIME RISE ACADEMY sur Railway

Un seul service « site » (avec volume de fichiers) + un service MySQL. Le service du site lance lui-même la file d'attente et le planificateur (`start-container.sh`).

Sources : [guide Laravel de Railway](https://railway.com/guides/laravel), [Railpack PHP](https://railpack.com/languages/php), [volumes](https://docs.railway.com/volumes/reference).

## Ce qui est déjà prêt dans le dépôt

| Fichier | Rôle |
|---|---|
| `composer.json` | PHP `^8.4` (exigé par les dépendances Symfony 8.2 et Spatie) ; extensions `gd` (QR code des certificats) et `pdo_mysql` |
| `bootstrap/app.php` | `trustProxies(at: '*')` : https et IP du visiteur derrière le proxy Railway |
| `start-container.sh` | Remplace le script Laravel de Railpack : migrations, rôles et permissions, `storage:link`, `optimize`, file d'attente, planificateur, puis FrankenPHP |
| `railway.json` | Contrôle de santé `/up`, redémarrage en cas d'échec |

Railpack détecte Laravel tout seul, lance `composer install` puis `npm run build`, et met en cache la configuration, les routes et les vues.

## Pas à pas

1. **Pousser le code sur GitHub** (`github.com/mihin2020/prime`).
2. Sur railway.com : *New Project* → *Deploy from GitHub repo* → choisir le dépôt.
3. Dans le projet : *Create* → *Database* → **MySQL**.
4. Service du site → *Variables* (voir la liste plus bas).
5. Service du site → *Settings* → *Volumes* → créer un volume monté sur **`/app/storage/app`** (images, médias, certificats, factures).
6. Service du site → *Settings* → *Networking* → *Generate Domain* (ou domaine personnalisé), puis mettre cette adresse dans `APP_URL`.
7. Attendre le déploiement, ouvrir `https://…/up` (doit répondre) puis le site.
8. **Créer le premier administrateur** (aucun compte par défaut en production), avec la CLI Railway :
   ```powershell
   railway ssh
   php artisan prime:create-admin vous@exemple.com --name="Prénom Nom"
   ```
   Le mot de passe (12 caractères minimum, lettres, chiffres, symboles) est demandé en direct. La double authentification est demandée à la première connexion.
9. Dans l'administration : ressaisir les réglages (Paramètres : paiement, Zoom, Google, logo…). Les réglages de votre poste local ne suivent pas.

## Variables du service du site

| Variable | Valeur |
|---|---|
| `APP_KEY` | générée en local avec `php artisan key:generate --show` (ne jamais la réutiliser ailleurs) |
| `APP_ENV` | `production` (déjà défini par Railpack) |
| `APP_DEBUG` | `false` (déjà défini par Railpack) |
| `APP_URL` | `https://` + adresse du site |
| `APP_LOCALE` | `fr` (Railpack met `en` par défaut) |
| `DB_CONNECTION` | `mysql` |
| `DB_URL` | `${{MySQL.MYSQL_URL}}` (vérifier le nom exact dans l'onglet *Variables* du service MySQL) |
| `SESSION_DRIVER` / `QUEUE_CONNECTION` / `CACHE_STORE` | `database` |
| `SESSION_SECURE_COOKIE` | `true` |
| `LOG_CHANNEL` | `stderr` (déjà défini par Railpack) |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, `MAIL_SCHEME` | accès SMTP réel (secrets : seulement dans Railway, jamais dans le dépôt) |
| `RAILWAY_RUN_UID` | `0`, seulement si des erreurs de droits apparaissent sur le volume |

Les clés de paiement mobile, de Zoom et de Google se saisissent dans Admin > Paramètres (chiffrées en base), pas dans les variables.

## Données de démonstration en ligne (« seeder »)

En production, la base ne contient au départ que les rôles et permissions. Pour y charger les mêmes données qu'en local (programmes, cohortes, cours, quiz, offres, pages, FAQ, commandes et CRM d'essai) :

1. Dans les variables Railway, ajouter `SEED_DEMO_DATA=true`.
2. Pousser le code : au démarrage, `start-container.sh` lance `DemoSeeder`.
3. Les données sont chargées **une seule fois** (repère `demo.seeded_at` dans les réglages) : ce qui est modifié ensuite dans l'administration n'est jamais écrasé.

**Comptes `.test`** (admin@, formatrice@, organisation@, apprenant@prime.test) : en ligne ils n'ont **aucun mot de passe connu** (mot de passe aléatoire). Pour pouvoir s'y connecter, ajouter la variable `DEMO_PASSWORD` avec un mot de passe fort de votre choix (secret, à saisir dans Railway) **avant** le premier chargement. Ne jamais réutiliser `PrimeRise2027!` en ligne : le dépôt le contient.

Une fois la présentation terminée, supprimer ces comptes et données de démonstration depuis l'administration. Ne sont **pas** repris : vos modifications locales faites dans l'administration (logo, réglages, secrets chiffrés avec la clé locale) ; ils sont à ressaisir en ligne. Les paiements restent simulés (passerelle « mobile money simulé »).

## Google (connexion et Meet) à la mise en ligne

Dans la console Google, l'URI de redirection autorisée est `https://<votre domaine>/auth/google/callback` (voir `docs/GOOGLE-CONNEXION.md` et `docs/GOOGLE-MEET.md`).

## Limites à connaître

- **Redéploiement** : un service avec volume est coupé quelques secondes à chaque déploiement, même avec contrôle de santé. Pas de réplicas (un seul exemplaire).
- **Stockage** : 5 Go par défaut sur le plan Hobby (agrandissable, jamais réductible). Pour beaucoup de vidéos, prévoir un stockage objet (S3 / Railway Buckets), ce qui demande le paquet `league/flysystem-aws-s3-v3` et un changement de disque : pas fait ici.
- **Sauvegardes** : celles du volume sont à activer côté Railway ; sauvegarder aussi la base MySQL.
- **Envois lourds** : le `php.ini` par défaut de Railpack n'a pas de limite de taille d'envoi (le projet limite les vidéos à 500 Mo). Tester un envoi de cette taille sur le vrai service.
- **Version de PHP** : en local 8.5, sur Railway 8.4 (Railpack lit `composer.json`). Aucune différence connue pour ce projet.
- **Script de démarrage** : `start-container.sh` reprend les étapes du script Laravel de Railpack tel qu'il est aujourd'hui ; si Railpack en ajoute, il faudra les reporter.
- **Non testé sur Railway** : ces fichiers ont été vérifiés localement (tests, caches de production), pas encore sur un vrai déploiement.
