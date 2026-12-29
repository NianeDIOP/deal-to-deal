#!/usr/bin/env bash
# Sauvegarde de la base chaque nuit (et des photos le dimanche), gardée 14 jours sur le serveur.
# Lancé par la ligne cron de /etc/cron.d/2deal. Pour une copie hors du serveur, voir DEPLOIEMENT.md.
set -euo pipefail
DIR=/var/backups/2deal
STAMP="$(date +%F-%H%M)"
DB="$(grep '^DB_DATABASE=' /var/www/2deal/.env | cut -d= -f2-)"

mysqldump --defaults-extra-file="$HOME/.my.cnf" --single-transaction --quick --routines --no-tablespaces "$DB" \
    | gzip -9 > "$DIR/base-$STAMP.sql.gz.part"
mv "$DIR/base-$STAMP.sql.gz.part" "$DIR/base-$STAMP.sql.gz"

if [[ "$(date +%u)" == "7" ]]; then
    tar -czf "$DIR/photos-$STAMP.tar.gz" -C /var/www/2deal/storage/app public
fi

find "$DIR" -name 'base-*.sql.gz' -mtime +14 -delete
find "$DIR" -name 'photos-*.tar.gz' -mtime +30 -delete

# Copie hors du serveur, si un stockage distant a été réglé avec rclone (nom « sauvegardes »).
if command -v rclone >/dev/null && rclone listremotes 2>/dev/null | grep -q '^sauvegardes:'; then
    rclone copy "$DIR" sauvegardes:2deal --max-age 48h
fi

echo "$(date '+%F %T') sauvegarde faite : base-$STAMP.sql.gz"
