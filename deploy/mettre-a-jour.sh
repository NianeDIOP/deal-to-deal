#!/usr/bin/env bash
# Met en ligne la dernière version de la branche main. À lancer sur le serveur, en tant que « deal » :
#   sudo -u deal bash /var/www/2deal/deploy/mettre-a-jour.sh
# Première fois : ajouter --premiere-fois (clé de l'application, catégories, lien des photos).
set -euo pipefail
cd /var/www/2deal

FIRST=0
[[ "${1:-}" == "--premiere-fois" ]] && FIRST=1

on_error() {
    echo
    echo "ÉCHEC : la mise à jour s'est arrêtée (voir le message ci-dessus)."
    echo "Le site est en pause. Une fois corrigé, relancez ce script, ou remettez l'ancienne version en ligne avec : php artisan up"
}
trap on_error ERR

if [[ $FIRST -eq 0 ]]; then
    # Pause courte : les visiteurs voient « mise à jour en cours » et la page se recharge seule.
    php artisan down --refresh=15 --retry=30
fi

echo "== Code"
git fetch --quiet origin main
git reset --hard --quiet origin/main
git log -1 --format='Version : %h · %s · %cd' --date=format:'%d/%m/%Y %H:%M'

echo "== Dépendances PHP"
composer install --no-dev --optimize-autoloader --no-interaction --no-progress --quiet

echo "== Pages du site (Vite)"
npm ci --no-audit --no-fund --loglevel=error
npm run build --silent
rm -rf node_modules

if [[ $FIRST -eq 1 ]]; then
    grep -q '^APP_KEY=base64' .env || php artisan key:generate --force
fi

echo "== Base de données"
php artisan migrate --force

if [[ $FIRST -eq 1 ]]; then
    php artisan db:seed --class=CategorySeeder --force
    php artisan storage:link
fi

echo "== Mise en cache"
php artisan optimize
php artisan queue:restart
sudo /usr/bin/systemctl reload php8.3-fpm

php artisan up
trap - ERR
echo
echo "Mise à jour terminée : https://2deal.sn"
