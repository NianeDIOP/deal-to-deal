# Mise en ligne de 2deal.sn sur OVHcloud

Ce guide met le site en ligne sur un **VPS OVHcloud** (Ubuntu 24.04), derrière **Cloudflare**, avec PHP 8.3 et MySQL 8.
Comptez une demi-journée la première fois. Les mises à jour suivantes prennent 2 à 3 minutes.

Tous les comptes (OVHcloud, Cloudflare, domaine, GitHub) sont **au nom de la société DEAL TO DEAL**. Le prestataire et le partenaire technique y sont invités.

## 0. Ce qu'il faut avant de commencer

- Un VPS OVHcloud, par exemple le VPS-2 du devis, installé avec **Ubuntu 24.04**. OVHcloud envoie par e-mail son adresse IP et l'accès `ubuntu`.
- Le domaine **2deal.sn** réservé.
- Un compte Cloudflare (l'offre gratuite suffit).
- L'accès au dépôt GitHub `NianeDIOP/deal-to-deal`.

## 1. Se connecter au serveur avec une clé SSH

Une clé évite de taper un mot de passe, et donc de le faire circuler.

Sur votre PC (PowerShell) :

```powershell
ssh-keygen -t ed25519 -C "2deal.sn"
type $env:USERPROFILE\.ssh\id_ed25519.pub | ssh ubuntu@ADRESSE_IP "mkdir -p ~/.ssh && cat >> ~/.ssh/authorized_keys"
ssh ubuntu@ADRESSE_IP
```

Ensuite, sur le serveur, coupez la connexion par mot de passe :

```bash
sudo sed -i 's/^#\?PasswordAuthentication.*/PasswordAuthentication no/' /etc/ssh/sshd_config.d/*.conf /etc/ssh/sshd_config
sudo systemctl reload ssh
```

Ne fermez pas votre session avant d'avoir vérifié, dans une deuxième fenêtre, que `ssh ubuntu@ADRESSE_IP` marche toujours.

## 2. Le domaine dans Cloudflare

1. Dans Cloudflare : **Add a site** → `2deal.sn` → offre Free.
2. Chez le bureau d'enregistrement du domaine, remplacer les serveurs DNS par les deux serveurs donnés par Cloudflare. Cela prend de quelques minutes à 24 h.
3. Dans **DNS**, créer deux enregistrements, avec le nuage orange (« Proxied ») :
   - `A` · `2deal.sn` → adresse IP du VPS
   - `A` · `www` → adresse IP du VPS
4. Dans **SSL/TLS** → Overview : choisir **Full (strict)**.
5. Dans **SSL/TLS** → Origin Server : **Create Certificate** (15 ans, `2deal.sn` et `*.2deal.sn`). Gardez la page ouverte : le certificat et la clé servent à l'étape 4.

## 3. Le droit de lire le code sur GitHub

Si le dépôt est privé, le serveur a besoin d'une « clé de déploiement » en lecture seule. On la crée après l'étape 4.1, une fois l'utilisateur `deal` créé :

```bash
sudo -u deal ssh-keygen -t ed25519 -N "" -f /home/deal/.ssh/id_ed25519
sudo cat /home/deal/.ssh/id_ed25519.pub
```

Sur GitHub : dépôt → **Settings** → **Deploy keys** → **Add deploy key**, collez la clé, sans cocher « Allow write access ».

Si le dépôt est public, rien à faire : utilisez l'adresse `https://github.com/NianeDIOP/deal-to-deal.git`.

## 4. Installer le serveur

### 4.1 Le script d'installation

```bash
curl -fsSL -o installer-serveur.sh https://raw.githubusercontent.com/NianeDIOP/deal-to-deal/main/deploy/installer-serveur.sh
less installer-serveur.sh        # relisez-le avant de le lancer
sudo bash installer-serveur.sh git@github.com:NianeDIOP/deal-to-deal.git
```

Avec un dépôt privé, le téléchargement ci-dessus ne marche pas : copiez le fichier depuis votre PC avec `scp deploy/installer-serveur.sh ubuntu@ADRESSE_IP:`.

Le script installe Nginx, PHP 8.3, MySQL, Composer et Node.js 22. Il crée l'utilisateur `deal`, la base `deal_to_deal` avec un mot de passe aléatoire, le pare-feu (seuls SSH, HTTP et HTTPS restent ouverts) et les tâches automatiques.

**Le mot de passe de la base n'est jamais affiché** : il est écrit directement dans `/var/www/2deal/.env` et dans `/home/deal/.my.cnf`, lisibles seulement par `deal`.

Avec un dépôt privé, le clonage échoue la première fois, puisque la clé de déploiement n'existe pas encore. Créez-la (étape 3), puis relancez le script : il reprend là où il s'est arrêté.

### 4.2 Le certificat Cloudflare

```bash
sudo nano /etc/ssl/2deal/origin.pem    # collez « Origin Certificate »
sudo nano /etc/ssl/2deal/origin.key    # collez « Private Key »
sudo chmod 600 /etc/ssl/2deal/origin.key
sudo nginx -t && sudo systemctl reload nginx
```

### 4.3 Première mise en ligne du code

```bash
sudo -u deal bash /var/www/2deal/deploy/mettre-a-jour.sh --premiere-fois
```

Ce script installe les dépendances, construit les pages, crée la clé de l'application, crée les tables et les catégories, puis met tout en cache.

**Aucun compte de démonstration n'est créé en ligne.**

### 4.4 Le premier super administrateur

```bash
sudo -u deal php /var/www/2deal/artisan admin:creer
```

La commande demande le nom, l'e-mail, le téléphone et un mot de passe de 12 caractères au moins. Le mot de passe ne s'affiche pas pendant la frappe.

Ouvrez ensuite **https://2deal.sn/connexion**.

## 5. Régler le site depuis l'administration

Avec le compte super administrateur :

1. **État du serveur** : tous les points doivent être verts. Chaque point orange ou rouge dit quoi faire.
2. **Paramètres du site** :
   - nom, téléphone, WhatsApp, e-mail et horaires affichés au public ;
   - ouverture des inscriptions ;
   - délais de réclamation et d'annulation ;
   - **serveur d'e-mails**, par exemple `ssl0.ovh.net` port 465 SSL avec une adresse `contact@2deal.sn`, ou Brevo ; puis envoyez l'e-mail d'essai ;
   - **équipe** : ajoutez les autres administrateurs. Chacun reçoit un lien pour choisir son mot de passe.
3. **Paramètres de paiement** : agrégateur (PayDunya ou PayTech), clés, mode test puis réel, commission et frais de livraison.
4. **WhatsApp et SMS** : clés de Meta et d'Orange, mode test puis vrais envois, message d'essai.

Tant que tout n'est pas prêt, vous pouvez cocher **« Mettre le site en pause »** : le public voit une page d'attente, l'équipe continue de travailler.

## 6. Mettre à jour le site

Après chaque `git push` sur `main` :

```bash
ssh ubuntu@ADRESSE_IP
sudo -u deal bash /var/www/2deal/deploy/mettre-a-jour.sh
```

Le site passe en pause une minute environ, puis revient tout seul.

Si une étape échoue, le site reste en pause et le message dit pourquoi. Une fois la cause corrigée, relancez le script. Pour revenir en arrière tout de suite, tapez `sudo -u deal php /var/www/2deal/artisan up`.

Le script remet le code du serveur exactement à l'état de GitHub : ne modifiez jamais de fichier directement sur le serveur, sauf `.env`.

## 7. Sauvegardes

- **Chaque nuit à 3 h 30** : sauvegarde de la base dans `/var/backups/2deal`, gardée 14 jours.
- **Le dimanche** : sauvegarde des photos, gardée 30 jours.
- La page **État du serveur** passe au rouge si la dernière sauvegarde a plus de 36 heures.

**Une sauvegarde qui reste sur le même serveur ne protège pas d'une panne du serveur.** Il en faut aussi une copie ailleurs. Deux possibilités :

- activer l'option « Sauvegarde automatique » du VPS dans l'espace client OVHcloud ;
- et/ou régler `rclone` avec un stockage distant (Cloudflare R2, OVHcloud Object Storage) nommé `sauvegardes` : le script y copie alors chaque sauvegarde.

Pour restaurer une base :

```bash
sudo -u deal php /var/www/2deal/artisan down
gunzip -c /var/backups/2deal/base-AAAA-MM-JJ-HHMM.sql.gz | sudo -u deal mysql --defaults-extra-file=/home/deal/.my.cnf deal_to_deal
sudo -u deal php /var/www/2deal/artisan up
```

## 8. En cas de problème

| Où regarder | Commande |
| --- | --- |
| Erreurs du site | `sudo tail -n 50 /var/www/2deal/storage/logs/laravel-$(date +%F).log` |
| Erreurs de Nginx | `sudo tail -n 50 /var/log/nginx/error.log` |
| Sauvegardes | `sudo tail /var/www/2deal/storage/logs/sauvegarde.log` |
| Tâches planifiées | `sudo -u deal php /var/www/2deal/artisan schedule:list` |
| Envois échoués | page **État du serveur**, ou `sudo -u deal php /var/www/2deal/artisan queue:failed` |

Pour donner ou retirer les droits de super administrateur sans passer par le site : `sudo -u deal php /var/www/2deal/artisan admin:super adresse@exemple.sn` (ajouter `--retirer` pour les retirer).

## 9. Et avec un hébergement Web OVHcloud (mutualisé) ?

C'est possible, mais déconseillé pour ce site :

- les tâches planifiées n'y tournent au mieux qu'**une fois par heure**. Il faudrait alors mettre `QUEUE_CONNECTION=sync`, et chaque e-mail ou message ferait attendre le visiteur ;
- **Node.js n'y est pas** : il faudrait construire les pages sur votre PC (`npm run build`) et envoyer le dossier `public/build` par FTP à chaque mise à jour ;
- **SSH n'existe qu'à partir de l'offre Pro**, et il n'y a ni pare-feu à régler ni contrôle de PHP (OPcache, taille des envois).

Le VPS prévu au devis évite tout cela pour un prix proche.
