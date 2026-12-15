#!/bin/bash
# Démarrage Railway (remplace le script Laravel fourni par Railpack, dont on reprend les étapes).
# Un seul service lance : le site (FrankenPHP), la file d'attente et le planificateur,
# car ils partagent le même volume de fichiers (un volume Railway = un seul service).
set -e

# Dossiers du volume monté sur /app/storage/app (vide au premier démarrage).
mkdir -p storage/app/public storage/app/private storage/framework/cache storage/framework/sessions storage/framework/views storage/logs

if [ "$RAILPACK_SKIP_MIGRATIONS" != "true" ]; then
  echo "Migrations ..."
  php artisan migrate --force
fi

# Rôles et permissions de référence (sans danger à répéter, aucune donnée de démonstration en production).
php artisan prime:sync-permissions || php artisan db:seed --force

php artisan storage:link --force
php artisan optimize:clear
php artisan optimize

# File d'attente (e-mails, certificats...) : relancée si elle s'arrête.
(
  while true; do
    php artisan queue:work --tries=3 --timeout=120 --max-time=3600 --sleep=3 || true
    sleep 2
  done
) &

# Planificateur (présence des classes en direct, rappels, renouvellements...) : une passe par minute.
(
  while true; do
    php artisan schedule:work || true
    sleep 2
  done
) &

echo "Démarrage du site ..."
exec docker-php-entrypoint --config /Caddyfile --adapter caddyfile 2>&1
