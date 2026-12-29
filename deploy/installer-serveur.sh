#!/usr/bin/env bash
# Prépare un VPS OVHcloud neuf (Ubuntu 24.04) pour 2deal.sn. À lancer une seule fois, en root :
#   sudo bash installer-serveur.sh https://github.com/NianeDIOP/deal-to-deal.git
#
# Installe Nginx, PHP 8.3, MySQL, Composer et Node.js, crée l'utilisateur « deal », la base de données
# (avec un mot de passe aléatoire que personne n'a besoin de connaître), le pare-feu et les tâches cron.
# Le code est ensuite mis en ligne par deploy/mettre-a-jour.sh.
set -euo pipefail

REPO="${1:-}"
APP_DIR=/var/www/2deal
APP_USER=deal
DB_NAME=deal_to_deal
BACKUP_DIR=/var/backups/2deal

if [[ $EUID -ne 0 ]]; then echo "À lancer en root : sudo bash $0 <adresse du dépôt GitHub>"; exit 1; fi
if [[ -z "$REPO" ]]; then echo "Indiquez l'adresse du dépôt, par exemple : git@github.com:NianeDIOP/deal-to-deal.git"; exit 1; fi

echo "== 1/8 Paquets du système"
export DEBIAN_FRONTEND=noninteractive
apt-get update -q
apt-get upgrade -yq
apt-get install -yq nginx mysql-server git unzip curl gnupg ufw fail2ban \
    php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip \
    php8.3-gd php8.3-intl php8.3-bcmath php8.3-opcache composer

echo "== 2/8 Node.js 22 (dépôt officiel NodeSource), pour construire les pages du site"
if ! command -v node >/dev/null || [[ "$(node -v | cut -d. -f1 | tr -d v)" -lt 22 ]]; then
    install -d -m 0755 /etc/apt/keyrings
    curl -fsSL https://deb.nodesource.com/gpgkey/nodesource-repo.gpg.key | gpg --dearmor --yes -o /etc/apt/keyrings/nodesource.gpg
    echo "deb [signed-by=/etc/apt/keyrings/nodesource.gpg] https://deb.nodesource.com/node_22.x nodistro main" > /etc/apt/sources.list.d/nodesource.list
    apt-get update -q && apt-get install -yq nodejs
fi

echo "== 3/8 Utilisateur $APP_USER et dossiers"
id "$APP_USER" >/dev/null 2>&1 || adduser --disabled-password --gecos "" "$APP_USER"
usermod -aG "$APP_USER" www-data
install -d -o "$APP_USER" -g "$APP_USER" -m 0750 "$APP_DIR" "$BACKUP_DIR"

echo "== 4/8 Base de données"
if [[ ! -f /home/$APP_USER/.my.cnf ]]; then
    DB_PASS="$(openssl rand -base64 30 | tr -dc 'A-Za-z0-9' | head -c 32)"
    mysql --protocol=socket -uroot <<SQL
CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$APP_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
ALTER USER '$APP_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$APP_USER'@'localhost';
FLUSH PRIVILEGES;
SQL
    # Identifiants lus par les sauvegardes et recopiés dans le .env : jamais affichés.
    printf '[client]\nuser=%s\npassword=%s\nhost=127.0.0.1\n' "$APP_USER" "$DB_PASS" > /home/$APP_USER/.my.cnf
    chown "$APP_USER:$APP_USER" /home/$APP_USER/.my.cnf
    chmod 600 /home/$APP_USER/.my.cnf
fi
DB_PASS="$(grep '^password=' /home/$APP_USER/.my.cnf | cut -d= -f2-)"

echo "== 5/8 Code du site"
if [[ ! -d "$APP_DIR/.git" ]]; then
    # Empreinte de GitHub connue d'avance : le clonage ne pose pas de question.
    sudo -u "$APP_USER" install -d -m 0700 /home/$APP_USER/.ssh
    sudo -u "$APP_USER" sh -c "ssh-keyscan -t ed25519 github.com >> /home/$APP_USER/.ssh/known_hosts 2>/dev/null"
    if ! sudo -u "$APP_USER" git clone "$REPO" "$APP_DIR"; then
        echo
        echo "Le code n'a pas pu être récupéré. Si le dépôt est privé, ajoutez la clé de déploiement"
        echo "(DEPLOIEMENT.md, étape 3), puis relancez ce script : il reprend là où il s'est arrêté."
        exit 1
    fi
fi
if [[ ! -f "$APP_DIR/.env" ]]; then
    install -o "$APP_USER" -g "$APP_USER" -m 0640 "$APP_DIR/deploy/env.production.exemple" "$APP_DIR/.env"
    sed -i "s|^DB_PASSWORD=.*|DB_PASSWORD=$DB_PASS|" "$APP_DIR/.env"
fi
unset DB_PASS

echo "== 6/8 PHP (pool dédié, OPcache, taille des photos)"
cat > /etc/php/8.3/fpm/pool.d/deal.conf <<CONF
[deal]
user = $APP_USER
group = $APP_USER
listen = /run/php/php8.3-fpm-deal.sock
listen.owner = www-data
listen.group = www-data
pm = dynamic
pm.max_children = 20
pm.start_servers = 4
pm.min_spare_servers = 2
pm.max_spare_servers = 6
pm.max_requests = 500
php_admin_value[upload_max_filesize] = 20M
php_admin_value[post_max_size] = 25M
php_admin_value[memory_limit] = 256M
php_admin_value[expose_php] = Off
CONF
cat > /etc/php/8.3/mods-available/2deal.ini <<CONF
opcache.enable=1
opcache.memory_consumption=192
opcache.max_accelerated_files=20000
opcache.validate_timestamps=0
upload_max_filesize=20M
post_max_size=25M
expose_php=Off
CONF
ln -sf /etc/php/8.3/mods-available/2deal.ini /etc/php/8.3/fpm/conf.d/90-2deal.ini
rm -f /etc/php/8.3/fpm/pool.d/www.conf
systemctl restart php8.3-fpm

echo "== 7/8 Nginx, certificat, Cloudflare"
install -d -m 0755 /etc/ssl/2deal
if [[ ! -f /etc/ssl/2deal/origin.pem ]]; then
    # Certificat provisoire, à remplacer par le certificat d'origine Cloudflare (voir DEPLOIEMENT.md).
    openssl req -x509 -nodes -newkey rsa:2048 -days 30 -subj "/CN=2deal.sn" \
        -keyout /etc/ssl/2deal/origin.key -out /etc/ssl/2deal/origin.pem >/dev/null 2>&1
    chmod 600 /etc/ssl/2deal/origin.key
fi
bash "$APP_DIR/deploy/cloudflare-ip.sh"
cp "$APP_DIR/deploy/nginx-2deal.sn.conf" /etc/nginx/sites-available/2deal.sn
ln -sf /etc/nginx/sites-available/2deal.sn /etc/nginx/sites-enabled/2deal.sn
rm -f /etc/nginx/sites-enabled/default
sed -i 's/# server_tokens off;/server_tokens off;/' /etc/nginx/nginx.conf
nginx -t
systemctl reload nginx

echo "== 8/8 Pare-feu et tâches automatiques"
ufw allow OpenSSH
ufw allow 'Nginx Full'
ufw --force enable
cp "$APP_DIR/deploy/cron-2deal" /etc/cron.d/2deal
chmod 644 /etc/cron.d/2deal
chmod +x "$APP_DIR/deploy/"*.sh
# Liste des adresses Cloudflare remise à jour chaque semaine.
echo "0 4 * * 1 root bash $APP_DIR/deploy/cloudflare-ip.sh && systemctl reload nginx" > /etc/cron.d/2deal-cloudflare
systemctl enable --now fail2ban >/dev/null 2>&1 || true

# OPcache ne relit pas les fichiers : mettre-a-jour.sh recharge PHP après chaque mise à jour.
echo "deal ALL=(root) NOPASSWD: /usr/bin/systemctl reload php8.3-fpm" > /etc/sudoers.d/2deal
chmod 440 /etc/sudoers.d/2deal

cat <<FIN

Serveur prêt. Étapes suivantes (détaillées dans DEPLOIEMENT.md) :
  1. sudo -u $APP_USER bash $APP_DIR/deploy/mettre-a-jour.sh --premiere-fois
  2. sudo -u $APP_USER php $APP_DIR/artisan admin:creer
  3. Remplacer le certificat provisoire par le certificat d'origine Cloudflare.
FIN
