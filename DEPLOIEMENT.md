# Mise en ligne de 2deal.sn

Deux façons de mettre le site en ligne :

- **A. Hébergement Web OVHcloud (mutualisé)** : c'est l'hébergement actuel (cluster100). Pas d'accès en ligne de commande nécessaire : on envoie les fichiers par SFTP, puis une page d'installation fait le reste.
- **B. VPS OVHcloud** : prévu au devis pour plus tard. Plus rapide et sans les limites du mutualisé.

Tous les comptes (OVHcloud, domaine, GitHub) doivent être **au nom de la société DEAL TO DEAL**.

---

# A. Hébergement Web OVHcloud (mutualisé)

## A.1 Une seule fois, dans l'espace client OVHcloud

1. **Multisite** : Hébergements → votre hébergement → **Multisite** → Ajouter un domaine → `2deal.sn`.
   - Dossier racine : **`deal/public`**. C'est important : seul ce dossier doit être visible sur Internet.
   - Cochez **SSL**. Ajoutez aussi `www.2deal.sn` avec le même dossier.
   - Si le domaine n'est pas géré chez OVHcloud, faites pointer ses enregistrements `A` vers l'adresse IP de l'hébergement, indiquée dans l'onglet « Informations générales ».
2. **Certificat SSL** : onglet « Informations générales » → Certificat SSL → **Let's Encrypt**, gratuit. Attendez qu'il soit actif, de quelques minutes à quelques heures, avant d'ouvrir le site : le site redirige toujours vers https.
3. **Version de PHP** : le fichier `.ovhconfig` envoyé avec le site demande PHP 8.3. Vérifiez dans « Informations générales » que la version affichée est bien 8.3. Sinon, choisissez-la avec « Modifier la configuration ».
4. **Base de données** : onglet « Bases de données ». Notez le serveur, le nom de la base et l'utilisateur. Le mot de passe se change ici si besoin.

## A.2 Préparer l'envoi sur le PC

Depuis le dossier du projet, dans Git Bash :

```bash
bash deploy/ovh/preparer-envoi.sh
```

Le script crée `../envoi-ovh/deal` avec :
- le code de la dernière version enregistrée dans git ;
- les dépendances PHP ;
- les pages construites ;
- un fichier `.env`, créé seulement la première fois, avec une clé d'application et un jeton d'installation tirés au hasard.

**Ouvrez `envoi-ovh/deal/.env` et remplissez `DB_HOST`, `DB_DATABASE`, `DB_USERNAME` et `DB_PASSWORD`** avec les données de la base OVHcloud. Ce fichier ne va jamais sur GitHub.

## A.3 Envoyer par SFTP

Avec FileZilla :
- hôte : `sftp://ftp.cluster100.hosting.ovh.net`, port 22 ;
- utilisateur et mot de passe : ceux du FTP de l'hébergement.

Glissez le dossier `deal` à la racine de l'hébergement, pour obtenir `./deal/public`, `./deal/app`, etc. Vérifiez que les fichiers cachés (`.env`, `.htaccess`, `.ovhconfig`) sont bien partis : dans FileZilla, menu Serveur → Forcer l'affichage des fichiers cachés.

La première fois, l'envoi compte environ 10 000 fichiers et prend 15 à 30 minutes.

## A.4 Installer

Ouvrez l'adresse affichée à la fin du script : `https://2deal.sn/installation/<jeton>`. Le jeton est aussi dans le `.env`, à la ligne `INSTALL_TOKEN`.

1. Toutes les vérifications doivent être vertes. Si la base est en rouge, corrigez `DB_…` dans `.env`, renvoyez ce fichier, puis rechargez la page.
2. Cliquez sur **Lancer** : la page crée les tables et les catégories, prépare le dossier des photos et met le site en cache.
3. Remplissez **Premier super administrateur**. Le formulaire disparaît dès qu'un compte administrateur existe.
4. Connectez-vous sur `https://2deal.sn/connexion`.

**Aucun compte de démonstration n'est créé en ligne.**

## A.5 La tâche planifiée

Espace client → Hébergements → **Tâches planifiées - Cron** → Ajouter une planification :
- Commande à exécuter : `deal/deploy/ovh/cron.php`
- Langage : PHP 8.3
- Fréquence : toutes les heures
- Cochez « Recevoir un e-mail en cas d'erreur ».

Elle confirme les réceptions 48 h après la livraison et annule les commandes en ligne restées impayées.

## A.6 Régler le site depuis l'administration

1. **État du serveur** : tout doit être vert. La ligne « Tâches planifiées » passe au vert après le premier passage du cron.
2. **Paramètres du site** :
   - coordonnées affichées au public ;
   - ouverture des inscriptions et délais ;
   - **serveur d'e-mails** : bouton « OVHcloud », avec une adresse e-mail créée dans l'espace client, par exemple `contact@2deal.sn`. Puis envoyez l'e-mail d'essai ;
   - **équipe d'administration**.
3. **Paramètres de paiement**, puis **WhatsApp et SMS**.

Tant que tout n'est pas prêt, cochez **« Mettre le site en pause »** dans Paramètres du site.

## A.7 Mettre à jour le site

1. Sur le PC : `bash deploy/ovh/preparer-envoi.sh`. Le `.env` de l'envoi précédent est gardé.
2. Par SFTP, renvoyez le dossier `deal`, en remplaçant les fichiers. **N'envoyez pas** le dossier `public/storage` du PC, qui est vide : en ligne, il contient les photos des fournisseurs.
3. Ouvrez la page d'installation et cliquez sur **Lancer**.

Pendant une grosse mise à jour, mettez le site en pause depuis Paramètres du site.

## A.8 Sauvegardes

OVHcloud garde automatiquement 7 jours de sauvegardes des fichiers et de la base. Elles se restaurent depuis l'espace client : onglet « FTP - SSH » → Restaurer une sauvegarde, et onglet « Bases de données » → Restaurer.

Pour garder une copie chez vous, une fois par semaine : onglet « Bases de données » → « … » → **Créer une sauvegarde**, puis téléchargez-la. Les photos sont dans `deal/public/storage` : récupérez-les par SFTP.

## A.9 Sécurité

- La page d'installation n'est accessible qu'avec le jeton, long de 48 caractères. Une fois le site vérifié, cliquez sur **« Fermer la page d'installation »** en bas de la page : la ligne `INSTALL_TOKEN` du `.env` en ligne est vidée et l'adresse ne marche plus.
- Mise à jour suivante : envoyez `deal.zip` et le script de décompression (`deploy/ovh/deballer.php`, renommé `deballer-<code au hasard>.php`) dans `deal/public`, puis ouvrez le script. Il décompresse, crée un **nouveau jeton** si la page était fermée et affiche la nouvelle adresse d'installation. Lancez l'installation, puis refermez la page.
- Ne gardez pas les mots de passe de l'hébergement dans un fichier texte. Changez ceux qui ont circulé (FTP et base) depuis l'espace client, puis mettez à jour `DB_PASSWORD` dans le `.env` en ligne.
- Le dossier racine doit être `deal/public`. Si OVHcloud ne le permet pas, le fichier `deal/.htaccess` renvoie tout vers `public/` et refuse l'accès aux fichiers cachés.

---

# B. VPS OVHcloud (plus tard)

Ce guide met le site en ligne sur un **VPS OVHcloud** (Ubuntu 24.04), derrière **Cloudflare**, avec PHP 8.3 et MySQL 8.
Comptez une demi-journée la première fois. Les mises à jour suivantes prennent 2 à 3 minutes.

Tous les comptes (OVHcloud, Cloudflare, domaine, GitHub) sont **au nom de la société DEAL TO DEAL**. Le prestataire et le partenaire technique y sont invités.

### B.0 Ce qu'il faut avant de commencer

- Un VPS OVHcloud, par exemple le VPS-2 du devis, installé avec **Ubuntu 24.04**. OVHcloud envoie par e-mail son adresse IP et l'accès `ubuntu`.
- Le domaine **2deal.sn** réservé.
- Un compte Cloudflare (l'offre gratuite suffit).
- L'accès au dépôt GitHub `NianeDIOP/deal-to-deal`.

### B.1 Se connecter au serveur avec une clé SSH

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

### B.2 Le domaine dans Cloudflare

1. Dans Cloudflare : **Add a site** → `2deal.sn` → offre Free.
2. Chez le bureau d'enregistrement du domaine, remplacer les serveurs DNS par les deux serveurs donnés par Cloudflare. Cela prend de quelques minutes à 24 h.
3. Dans **DNS**, créer deux enregistrements, avec le nuage orange (« Proxied ») :
   - `A` · `2deal.sn` → adresse IP du VPS
   - `A` · `www` → adresse IP du VPS
4. Dans **SSL/TLS** → Overview : choisir **Full (strict)**.
5. Dans **SSL/TLS** → Origin Server : **Create Certificate** (15 ans, `2deal.sn` et `*.2deal.sn`). Gardez la page ouverte : le certificat et la clé servent à l'étape 4.

### B.3 Le droit de lire le code sur GitHub

Si le dépôt est privé, le serveur a besoin d'une « clé de déploiement » en lecture seule. On la crée après l'étape 4.1, une fois l'utilisateur `deal` créé :

```bash
sudo -u deal ssh-keygen -t ed25519 -N "" -f /home/deal/.ssh/id_ed25519
sudo cat /home/deal/.ssh/id_ed25519.pub
```

Sur GitHub : dépôt → **Settings** → **Deploy keys** → **Add deploy key**, collez la clé, sans cocher « Allow write access ».

Si le dépôt est public, rien à faire : utilisez l'adresse `https://github.com/NianeDIOP/deal-to-deal.git`.

### B.4 Installer le serveur

#### B.4.1 Le script d'installation

```bash
curl -fsSL -o installer-serveur.sh https://raw.githubusercontent.com/NianeDIOP/deal-to-deal/main/deploy/installer-serveur.sh
less installer-serveur.sh        # relisez-le avant de le lancer
sudo bash installer-serveur.sh git@github.com:NianeDIOP/deal-to-deal.git
```

Avec un dépôt privé, le téléchargement ci-dessus ne marche pas : copiez le fichier depuis votre PC avec `scp deploy/installer-serveur.sh ubuntu@ADRESSE_IP:`.

Le script installe Nginx, PHP 8.3, MySQL, Composer et Node.js 22. Il crée l'utilisateur `deal`, la base `deal_to_deal` avec un mot de passe aléatoire, le pare-feu (seuls SSH, HTTP et HTTPS restent ouverts) et les tâches automatiques.

**Le mot de passe de la base n'est jamais affiché** : il est écrit directement dans `/var/www/2deal/.env` et dans `/home/deal/.my.cnf`, lisibles seulement par `deal`.

Avec un dépôt privé, le clonage échoue la première fois, puisque la clé de déploiement n'existe pas encore. Créez-la (étape 3), puis relancez le script : il reprend là où il s'est arrêté.

#### B.4.2 Le certificat Cloudflare

```bash
sudo nano /etc/ssl/2deal/origin.pem    # collez « Origin Certificate »
sudo nano /etc/ssl/2deal/origin.key    # collez « Private Key »
sudo chmod 600 /etc/ssl/2deal/origin.key
sudo nginx -t && sudo systemctl reload nginx
```

#### B.4.3 Première mise en ligne du code

```bash
sudo -u deal bash /var/www/2deal/deploy/mettre-a-jour.sh --premiere-fois
```

Ce script installe les dépendances, construit les pages, crée la clé de l'application, crée les tables et les catégories, puis met tout en cache.

**Aucun compte de démonstration n'est créé en ligne.**

#### B.4.4 Le premier super administrateur

```bash
sudo -u deal php /var/www/2deal/artisan admin:creer
```

La commande demande le nom, l'e-mail, le téléphone et un mot de passe de 12 caractères au moins. Le mot de passe ne s'affiche pas pendant la frappe.

Ouvrez ensuite **https://2deal.sn/connexion**.

### B.5 Régler le site depuis l'administration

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

### B.6 Mettre à jour le site

Après chaque `git push` sur `main` :

```bash
ssh ubuntu@ADRESSE_IP
sudo -u deal bash /var/www/2deal/deploy/mettre-a-jour.sh
```

Le site passe en pause une minute environ, puis revient tout seul.

Si une étape échoue, le site reste en pause et le message dit pourquoi. Une fois la cause corrigée, relancez le script. Pour revenir en arrière tout de suite, tapez `sudo -u deal php /var/www/2deal/artisan up`.

Le script remet le code du serveur exactement à l'état de GitHub : ne modifiez jamais de fichier directement sur le serveur, sauf `.env`.

### B.7 Sauvegardes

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

### B.8 En cas de problème

| Où regarder | Commande |
| --- | --- |
| Erreurs du site | `sudo tail -n 50 /var/www/2deal/storage/logs/laravel-$(date +%F).log` |
| Erreurs de Nginx | `sudo tail -n 50 /var/log/nginx/error.log` |
| Sauvegardes | `sudo tail /var/www/2deal/storage/logs/sauvegarde.log` |
| Tâches planifiées | `sudo -u deal php /var/www/2deal/artisan schedule:list` |
| Envois échoués | page **État du serveur**, ou `sudo -u deal php /var/www/2deal/artisan queue:failed` |

Pour donner ou retirer les droits de super administrateur sans passer par le site : `sudo -u deal php /var/www/2deal/artisan admin:super adresse@exemple.sn` (ajouter `--retirer` pour les retirer).

### B.9 Pourquoi un VPS plus tard

Sur l'hébergement Web, ces limites restent :

- les tâches planifiées n'y tournent au mieux qu'**une fois par heure**. C'est pourquoi le `.env` y met `QUEUE_CONNECTION=deferred` : les e-mails, WhatsApp et SMS partent juste après la réponse au visiteur, sans programme permanent. Un envoi qui échoue est gardé, et le bouton « Renvoyer les envois échoués » de la page État du serveur le relance ;
- **Node.js n'y est pas** : il faudrait construire les pages sur votre PC (`npm run build`) et envoyer le dossier `public/build` par FTP à chaque mise à jour ;
- **SSH n'existe qu'à partir de l'offre Pro**, et il n'y a ni pare-feu à régler ni contrôle de PHP (OPcache, taille des envois).

Le VPS prévu au devis les lève, pour un prix proche, quand le trafic le demandera.
