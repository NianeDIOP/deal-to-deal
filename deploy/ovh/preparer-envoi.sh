#!/usr/bin/env bash
# Prépare sur le PC le dossier à envoyer par SFTP sur l'hébergement Web OVHcloud.
# Depuis le dossier du projet (Git Bash) :  bash deploy/ovh/preparer-envoi.sh
#
# Résultat : ../envoi-ovh/deal, avec le code de la dernière version enregistrée (git),
# les dépendances PHP, les pages construites, et un .env (première fois seulement).
set -euo pipefail
cd "$(dirname "$0")/../.."
ROOT="$(pwd)"
OUT="$ROOT/../envoi-ovh"
DEST="$OUT/deal"

if [[ -n "$(git status --porcelain)" ]]; then
    echo "Attention : des changements ne sont pas enregistrés dans git, ils ne seront pas envoyés."
fi

echo "== Pages du site (Vite)"
npm run build --silent

echo "== Code ($(git log -1 --format='%h · %s'))"
KEEP_ENV=""
[[ -f "$DEST/.env" ]] && KEEP_ENV="$(mktemp)" && cp "$DEST/.env" "$KEEP_ENV"
rm -rf "$DEST"
mkdir -p "$DEST"
git archive HEAD | tar -x -C "$DEST"
cp -r public/build "$DEST/public/build"
rm -rf "$DEST/tests" "$DEST/.github" "$DEST/phpunit.xml" "$DEST/public/hot"
cp deploy/ovh/.ovhconfig "$DEST/.ovhconfig"
cp deploy/ovh/htaccess-racine "$DEST/.htaccess"
mkdir -p "$DEST/public/storage" "$DEST/storage/framework/cache/data" "$DEST/storage/framework/sessions" \
         "$DEST/storage/framework/views" "$DEST/storage/logs" "$DEST/storage/app/private"

echo "== Dépendances PHP (sans les outils de développement)"
( cd "$DEST" && composer install --no-dev --optimize-autoloader --no-interaction --no-progress --quiet --no-scripts )
rm -f "$DEST/bootstrap/cache/"*.php

if [[ -n "$KEEP_ENV" ]]; then
    mv "$KEEP_ENV" "$DEST/.env"
    echo "== .env : celui de l'envoi précédent est gardé"
else
    cp deploy/ovh/env.ovh.exemple "$DEST/.env"
    KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
    TOKEN="$(php -r 'echo bin2hex(random_bytes(24));')"
    php -r '$f=$argv[1]; $s=file_get_contents($f); $s=preg_replace("/^APP_KEY=.*$/m","APP_KEY=".$argv[2],$s); $s=preg_replace("/^INSTALL_TOKEN=.*$/m","INSTALL_TOKEN=".$argv[3],$s); file_put_contents($f,$s);' "$DEST/.env" "$KEY" "$TOKEN"
    echo "== .env créé : remplissez DB_HOST, DB_DATABASE, DB_USERNAME et DB_PASSWORD"
fi

FILES="$(find "$DEST" -type f | wc -l | tr -d ' ')"
echo
echo "Dossier prêt : $DEST ($FILES fichiers)"
echo "Page d'installation après l'envoi : https://2deal.sn/installation/$(grep '^INSTALL_TOKEN=' "$DEST/.env" | cut -d= -f2)"
