# DEAL TO DEAL

Place de marché B2B qui relie les fournisseurs et les commerçants du Sénégal
(vêtements, chaussures, électronique). Code de la **phase 1** : Laravel 12 côté
serveur, Vue.js 3 côté interface (avec Inertia.js), style Tailwind CSS aux
couleurs des maquettes (marine et or, police Montserrat).

## Ce que contient la phase 1

- **Comptes et rôles** : acheteur, fournisseur, administrateur. Inscription
  (acheteur ou fournisseur), chaque rôle arrive dans son espace.
- **Connexion par téléphone** : on se connecte avec son numéro (écrit comme on
  veut : `77 123 45 67`, `771234567`, `+221…`) ou son e-mail. Un numéro
  sénégalais valide est demandé à l'inscription, et un numéro n'a qu'un compte.
  « Mot de passe oublié » accepte aussi le numéro ; le lien part par e-mail
  (par SMS quand les SMS seront branchés).
- **Plusieurs offres par produit** : une fiche produit commune, sur laquelle
  chaque fournisseur pose son offre (prix, paliers, minimum, stock, délai).
  L'acheteur compare les offres, la moins chère d'abord.
- **Demandes de devis** (gratuites) : le commerçant décrit son besoin, les
  fournisseurs vérifiés répondent par un devis, il compare et accepte le
  meilleur, ce qui crée la commande. Le fournisseur ne voit jamais l'identité
  de l'acheteur. Un prix par demande pourra être activé plus tard
  (`MARKETPLACE_QUOTE_REQUEST_FEE`), une fois le paiement en ligne branché.
- **Messagerie interne** : l'acheteur écrit depuis un produit, un devis ou une
  commande. Le fournisseur ne voit qu'un code client et ne peut pas démarcher.
  Téléphones, e-mails et liens sont masqués (`app/Support/ContactFilter.php`),
  aussi dans les devis, notes et fiches produit ; l'administration voit les
  récidives dans Utilisateurs.
- **Avis après livraison** : une note et un commentaire par article livré. Le
  fournisseur peut répondre, l'administration masquer. L'acheteur reste
  anonyme (« Commerçant vérifié » et sa ville). L'acheteur confirme lui-même
  la réception avec « J'ai reçu ma commande ».
- **Réclamations** : l'acheteur signale un problème avec photos, en route ou
  dans les 48 h après la livraison ; le fournisseur répond ; l'administration
  tranche sous 72 h (remboursement total, partiel, retour ou rejet). Le
  remboursement est noté à la main tant que le paiement n'est pas branché.
- **Réception automatique** 48 h après la livraison, sans réclamation. En
  local : `php artisan commandes:confirmer-receptions` ; en production, le
  planificateur Laravel la lance chaque heure (`php artisan schedule:run`).
- **Promotions** : un fournisseur fixe une remise en % et une date de fin ;
  elle s'applique à tous ses paliers et alimente les « Offres du jour ».
- **Accueil** d'après la maquette AO02, uniquement avec des données réelles.
- **Catalogue** : catégories Vêtements, Chaussures, Électronique et leurs
  sous-catégories, recherche, filtres (catégorie, fournisseur, prix), tri,
  fiche produit avec **prix dégressifs** selon la quantité et commande minimum.
- **Panier** : regroupé par fournisseur, vérification du minimum et du stock,
  livraison offerte dès 300 000 FCFA par fournisseur (2 000 FCFA sinon).
- **Commandes** : un panier avec plusieurs fournisseurs crée une commande par
  fournisseur. Le stock est réservé à la commande et rendu en cas d'annulation.
  Suivi : en attente, confirmée, expédiée, livrée (ou annulée).
- **Espace fournisseur** : tableau de bord, produits et stock (ajout avec photo
  et paliers de prix), commandes reçues et mise à jour de leur statut.
- **Ma boutique** : le fournisseur présente son commerce (texte, logo, ville,
  quartier ou marché), vu par les acheteurs sur la liste des fournisseurs et sa
  vitrine ; les coordonnées y sont masquées. Adresse, téléphone, NINEA et RCCM
  ne sont vus que par l'équipe. Une fois la boutique validée, le nom et les
  numéros officiels ne changent plus que par l'équipe. Le tableau de bord
  rappelle ce qui manque.
- **Administration** : vue d'ensemble, validation des fournisseurs, modération
  du catalogue (publier, refuser, mettre à la une), commandes, catégories,
  utilisateurs (désactiver un compte).
- **Supervision des commandes** : l'équipe ouvre chaque commande (acheteur et
  fournisseur visibles), change son statut ou l'annule avec un motif (les deux
  parties sont prévenues ; une commande payée annulée est notée « à
  rembourser »). Bloqué pendant une réclamation ouverte. Notes internes et
  historique des interventions, jamais montrés aux clients ni aux fournisseurs.
  Filtre « À encaisser » pour l'argent des livraisons pas encore remis.
- **Paiement** : l'acheteur choisit Wave, Orange Money, Free Money, carte
  (en ligne via PayDunya ou PayTech, voir « Paiement en ligne ») ou le
  paiement à la livraison.
- **Reversements aux fournisseurs** : voir la section « Reversements » plus bas.
- **E-mails** : commandes, devis, messages, réclamations, validation des
  boutiques et des produits, mot de passe oublié. Le fournisseur n'y voit qu'un
  code client.
- **Données de démonstration** et **tests automatiques**.

## Ce qu'il faut sur le PC (Windows avec XAMPP)

| Outil | Version | Remarque |
| --- | --- | --- |
| XAMPP | avec **PHP 8.2 ou plus** | fournit PHP et MySQL (MariaDB) |
| Composer | 2.x | https://getcomposer.org/download/ |
| Node.js | **22 LTS** (au moins 20.19) | https://nodejs.org/ |
| Git | 2.x | https://git-scm.com/download/win |

Vérifier dans un terminal (PowerShell ou Git Bash) :

```bash
php -v
composer -V
node -v
npm -v
```

Si `php` n'est pas reconnu, ajoutez `C:\xampp\php` au PATH de Windows.

Dans `C:\xampp\php\php.ini`, ces lignes doivent être actives (sans `;` devant) :
`extension=fileinfo`, `extension=mbstring`, `extension=openssl`,
`extension=pdo_mysql`, `extension=zip`.

## Installation (la première fois)

1. Démarrer **MySQL** dans le panneau XAMPP.
2. Ouvrir http://localhost/phpmyadmin et créer une base nommée
   `deal_to_deal`, interclassement `utf8mb4_unicode_ci`.
3. Dans un terminal, aller dans le dossier du projet :

```bash
cd "C:\xampp\htdocs\deal to deal\deal-to-deal"
git pull origin main
composer install
copy .env.example .env
php artisan key:generate
php artisan storage:link
php artisan migrate --seed
npm install
```

(Sous Git Bash, remplacez `copy` par `cp`.)

Le fichier `.env` est déjà réglé pour XAMPP : base `deal_to_deal`,
utilisateur `root`, sans mot de passe. Modifiez `DB_PASSWORD` si votre MySQL
en a un.

## Lancer le site en local

Ouvrir **deux terminaux** dans le dossier du projet :

```bash
# Terminal 1 : le serveur Laravel
php artisan serve --host=127.0.0.1 --port=8765
```

```bash
# Terminal 2 : l'interface Vue.js (rechargement automatique)
npm run dev
```

Puis ouvrir **http://127.0.0.1:8765**.

Pour tout lancer dans un seul terminal : `composer run dev` (même adresse).

Le port 8765 est réservé à DEAL TO DEAL car, sur ce PC, Apache (XAMPP) occupe déjà le port 8000
pour une autre application : `localhost:8000` afficherait cette autre application. Si vous changez
de port, changez aussi `APP_URL` dans `.env` (liens des e-mails et retour après paiement).
Si une page reste blanche alors que `npm run dev` est arrêté, supprimez le fichier `public/hot`.

### Comptes de démonstration

Mot de passe pour tous : `password`. On se connecte avec le numéro **ou** l'e-mail.

| Rôle | Téléphone | E-mail |
| --- | --- | --- |
| Administrateur | 33 800 00 00 | admin@dealtodeal.test |
| Acheteur (Boutique Awa Mode) | 77 000 00 01 | acheteur@dealtodeal.test |
| Acheteur (Keur Serigne Shop) | 77 000 00 02 | acheteur2@dealtodeal.test |
| Acheteur (Seck Boutique, a laissé des avis) | 77 000 00 03 | acheteur3@dealtodeal.test |
| Fournisseur vérifié (Ets Ndiaye Textile) | 77 000 00 10 | fournisseur@dealtodeal.test |
| Fournisseur vérifié (Touba Chaussures Gros) | 77 000 00 11 | chaussures@dealtodeal.test |
| Fournisseur vérifié (Colobane Électro) | 77 000 00 12 | electro@dealtodeal.test |
| Fournisseur vérifié (Médina Wax et Textile, concurrent du textile) | 77 000 00 14 | textile2@dealtodeal.test |
| Fournisseur vérifié (Sandaga Phone Center, concurrent de l'électronique) | 77 000 00 15 | electro2@dealtodeal.test |
| Fournisseur en attente de validation | 77 000 00 13 | nouveau@dealtodeal.test |

Les noms, boutiques et prix sont fictifs. Ces comptes ne doivent jamais être
créés en production.

## Récupérer les mises à jour

Quand du nouveau code est envoyé sur GitHub :

```bash
cd "C:\xampp\htdocs\deal to deal\deal-to-deal"
git pull origin main
composer install
npm install
php artisan migrate
```

Pour repartir d'une base propre avec les données de démonstration :
`php artisan migrate:fresh --seed` (efface toutes les données locales).

### Grande démonstration (vraies photos, six mois d'activité)

`php artisan db:seed --class=GrandeDemoSeeder`, après les données de base.

Elle ajoute environ 130 produits avec photo, 24 boutiques, 70 commerçants, 1 200 commandes, des avis,
devis, messages et réclamations. Le premier lancement télécharge les photos (environ 3 minutes, connexion
nécessaire) ; les suivants prennent quelques secondes. Elle refuse de tourner en production.

- Comptes : `boutique01@demo.dealtodeal.test` à `boutique24@…`, `commercant01@…` à `commercant70@…`, mot de passe `password`.
- Les photos ne sont pas dans le dépôt. Source, auteur et licence de chacune : `database/seeders/Demo/photos.json`.
- Les photos marquées « démonstration seulement » montrent des marques et viennent de DummyJSON :
  **à remplacer par celles des fournisseurs avant la mise en ligne.**

## Paramètres de paiement (super administrateur)

Menu **Paramètres de paiement** de l'administration, visible seulement par le super administrateur
(`admin@dealtodeal.test` dans les données de démonstration). On y règle :

- les moyens proposés aux acheteurs et le plafond du paiement à la livraison ;
- l'agrégateur (PayDunya ou PayTech), ses clés et le mode test ou vrais paiements ;
- la commission, les frais de livraison et le seuil de livraison offerte.

Chaque enregistrement demande le mot de passe, est noté dans l'historique et envoyé par e-mail aux
super administrateurs. Les clés sont chiffrées avec `APP_KEY` et ne sont jamais réaffichées :
**si `APP_KEY` change, il faut les saisir à nouveau.**

Donner ou retirer le rôle (uniquement à un compte administrateur) :
`php artisan admin:super adresse@exemple.sn` ou `php artisan admin:super adresse@exemple.sn --retirer`.

## Paiement en ligne

Quand l'acheteur choisit Wave, Orange Money, Free Money ou la carte, il passe sur la page de
l'agrégateur choisi par le super administrateur. Le fournisseur n'est prévenu, et ne peut préparer
la commande, qu'une fois le paiement reçu. Le paiement à la livraison ne change pas.

- **Essais sur le PC :** sans agrégateur et en mode test, une page « Simulateur de paiement »
  remplace PayDunya ou PayTech. Elle n'existe jamais en production (`PAYMENT_SIMULATOR=false`
  pour la couper ailleurs).
- **Vérification :** l'état du paiement est toujours demandé à l'agrégateur ou lu dans une
  notification signée, jamais pris dans l'adresse de retour. Un montant différent, ou un paiement
  reçu pour une commande annulée, est marqué « à vérifier » et envoyé par e-mail aux administrateurs.
- **Notification (IPN) :** `https://votre-domaine/paiement/notification/paydunya` ou `/paytech`,
  affichée dans les paramètres. Elle n'arrive que sur un site en ligne en https. PayTech confirme
  uniquement par cette notification.
- **Impayés :** une commande à payer en ligne et impayée après 24 h est annulée et son stock
  remis en vente (`MARKETPLACE_UNPAID_CANCEL_HOURS`). Cela passe par le cron `schedule:run`.
- **À faire avec le compte marchand :** les appels suivent la documentation PayDunya « HTTP/JSON »
  et PayTech « request-payment ». Avant d'activer les vrais paiements, refaire un paiement test
  complet avec les clés de test et vérifier les noms de champs dans la documentation officielle.
- Les remboursements se font dans l'espace de l'agrégateur ; le site note ensuite « Remboursé ».

## Reversements

Le fournisseur reçoit l'argent de ses ventes, moins la commission. **Le site calcule, l'équipe verse** :
aucun argent ne part tout seul.

- **Part du fournisseur** = total payé par l'acheteur (livraison comprise, il livre lui-même en phase 1)
  − remboursement décidé après une réclamation − commission sur la marchandise.
- **Commission selon la catégorie** : dans « Paramètres de paiement », le super administrateur peut donner
  un taux à une catégorie ou à une sous-catégorie. Vide, une sous-catégorie suit sa catégorie, et une
  catégorie suit le taux général. Chaque changement est noté dans l'historique et envoyé par e-mail aux
  super administrateurs. La page Catégories montre le taux de chacune, le fournisseur les voit dans
  « Mes reversements ».
- **Taux figé** : chaque article commandé garde le taux de sa catégorie en vigueur quand la commande a été
  passée. Une commande de plusieurs catégories a donc plusieurs taux ; un remboursement baisse la
  commission en proportion.
- **Quand l'argent est prêt** : réception confirmée, délai de réclamation (48 h) passé, aucune
  réclamation ouverte, et paiement en ligne reçu. Avant, le fournisseur voit la vente « en attente »
  avec la raison.
- **Paiement à la livraison** : l'argent encaissé revient à DEAL TO DEAL. Dès que la commande est en
  route, l'équipe enregistre sa réception sur la fiche de la commande (montant égal au total, une seule
  fois, référence du reçu facultative) ; la commande passe « payée », le fournisseur est prévenu, et la
  vente est reversée comme un paiement en ligne. Tant que l'argent n'est pas remis, la vente reste en
  attente. Pour une vente ancienne dont le fournisseur a gardé l'argent, il doit la commission, retirée
  de son prochain reversement.
- **Côté fournisseur** (menu « Mes reversements ») : compte Wave, Orange Money ou Free Money, protégé
  par le mot de passe ; chaque changement lui est signalé par e-mail.
- **Côté administration** (menu « Reversements ») : une carte par fournisseur avec le détail des
  ventes. L'équipe envoie l'argent depuis son compte, puis enregistre la référence de la transaction.
  Le fournisseur reçoit un e-mail. Un compte modifié depuis moins de 72 h est signalé : appeler le
  fournisseur avant d'envoyer.
- Un montant qui a changé entre l'ouverture de la page et l'enregistrement est refusé, et une vente
  ne peut pas être reversée deux fois.

## WhatsApp et SMS

Le site prévient acheteurs et fournisseurs sur leur téléphone aux étapes qui comptent :
nouvelle commande, suivi (enregistrée, confirmée, expédiée, livrée, annulée), devis reçu,
nouveau message, réclamation, reversement envoyé, boutique validée, mot de passe oublié.

- **WhatsApp d'abord** (API officielle de Meta, environ 2,5 FCFA le message). Si WhatsApp
  est coupé ou échoue, les messages importants partent par **SMS** (Orange Developer,
  environ 20 FCFA). Devis et messages ne partent jamais par SMS, trop cher.
- **Réglages** : menu « WhatsApp et SMS », réservé au super administrateur. Mode test
  (rien ne part, tout est noté dans le journal) ou vrais envois, clés chiffrées, message
  d'essai, journal des 40 derniers envois et coût estimé du mois. Chaque changement est
  noté et envoyé par e-mail aux super administrateurs.
- **Consentement** : case cochée à l'inscription, et lien au bas des e-mails d'alerte pour
  tout couper. Seul le lien « Mot de passe oublié » part toujours, puisqu'on le demande.
- **SMS moins chers** : les caractères hors de l'alphabet GSM (ê, ç, « »…) sont remplacés,
  sinon un SMS passe de 160 à 70 caractères.
- Seulement vers un mobile sénégalais (70 à 78). Le fournisseur ne reçoit jamais le nom ni le
  numéro du client. Un envoi qui échoue est noté et ne bloque jamais l'action.

**Pour passer aux vrais envois**

1. WhatsApp : sur Meta for Developers, créer une application « Business » au nom de la société,
   ajouter WhatsApp, enregistrer le numéro de DEAL TO DEAL (pas déjà utilisé dans l'application
   WhatsApp), faire vérifier l'entreprise (RCCM, NINEA), créer un utilisateur système avec un
   jeton permanent. Copier le *Phone number ID* et le jeton dans « WhatsApp et SMS ».
2. Créer les modèles dans le Gestionnaire WhatsApp : catégorie « Utilitaire », langue
   « Français », avec exactement les noms et textes listés sur la page « WhatsApp et SMS »
   (`app/Messaging/Templates.php`). Un modèle non validé est refusé et le SMS prend le relais.
3. SMS : sur developer.orange.com, créer une application abonnée à « SMS Sénégal », acheter un
   forfait, copier le Client ID, le Client secret et le numéro du compte. Le nom d'expéditeur
   « DEALTODEAL » se demande à Orange.
4. Envoyer un message d'essai, puis passer en « Vrais envois ».

Les coûts estimés du journal se règlent avec `MESSAGING_COST_WHATSAPP` et `MESSAGING_COST_SMS`
dans `.env`. En production, mettre les envois dans une file d'attente (`QUEUE_CONNECTION`)
évitera d'attendre les services pendant une action.

## E-mails

Sur le PC, aucun e-mail ne part vraiment : une copie est lisible sur
**http://127.0.0.1:8765/emails-test** (en développement et depuis ce PC seulement).

Pour essayer un vrai serveur d'envoi sans écrire aux clients, remplir
`MAIL_ALWAYS_TO` dans `.env` : tout part vers cette seule adresse.

En production, dans `.env` :

- `APP_ENV=production` et `APP_URL` avec la vraie adresse (les liens des e-mails en dépendent) ;
- `MAIL_MAILER=smtp`, puis `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` du service d'envoi ;
- `QUEUE_CONNECTION=deferred` sur l'hébergement Web OVHcloud (les envois partent juste après la réponse au visiteur, sans programme permanent), ou `database` sur un VPS avec un programme `queue:work` ;
- `MAIL_ALWAYS_TO` vide.

Régler aussi SPF, DKIM et DMARC sur le domaine, sinon les e-mails arrivent en indésirables.

Un seul cron suffit pour les e-mails et la réception automatique après 48 h :
`* * * * * php /chemin/du/site/artisan schedule:run`

Les textes sont dans `app/Support/Notify.php`, la mise en page dans `resources/views/emails`.

## Connexion par code, avec Google, et e-mail confirmé

- **Connexion par code** (`/connexion/code`) : un code à 6 chiffres, valable 10 minutes, par WhatsApp (SMS en secours) si un numéro est tapé, ou par e-mail si c'est une adresse. Le bouton n'apparaît que si l'envoi correspondant est branché (WhatsApp ou SMS en vrais envois, ou un serveur d'e-mails). Le code n'est gardé que chiffré, jamais dans le journal des messages ; 5 essais par code, un code par minute. En local, le code s'affiche à l'écran pour les essais.
- **Continuer avec Google** : à régler dans **Paramètres du site → Connexion avec Google** (ID client et code secret de la console Google Cloud ; la page donne l'adresse de retour à déclarer). Une adresse déjà inscrite se connecte ; une nouvelle commence son inscription avec son nom et son adresse déjà remplis, sans mot de passe à choisir. Seule une adresse confirmée par Google est acceptée.
- **Vérification de l'e-mail** : chaque inscription reçoit un lien de confirmation (valable 3 jours). Le super administrateur peut l'exiger dans le **centre de contrôle** (« Vérification de l'e-mail », coupée par défaut tant que les e-mails ne partent pas) : un compte non confirmé est alors renvoyé vers « Confirmez votre adresse » ; l'équipe n'est jamais bloquée.
- Ces trois options s'ouvrent ou se ferment dans le centre de contrôle, groupe « Comptes ».

Chez Meta, le modèle `code_connexion` est à créer dans la catégorie **Authentification** (et non Utilitaire).

## Tests

```bash
php artisan test
```

Les tests utilisent une base SQLite en mémoire : ils ne touchent pas à la base
MySQL.

## Organisation du code

| Dossier | Contenu |
| --- | --- |
| `app/Models` | User, Shop (boutique), Category, Product, ProductPriceTier, CartItem, Order, OrderItem |
| `app/Enums` | rôles, statuts des boutiques, produits, commandes et paiements, moyens de paiement |
| `app/Http/Controllers` | pages publiques, `Buyer/` (panier, commande), `Supplier/`, `Admin/`, `Auth/` |
| `app/Support/Cart.php` | calcul du panier (paliers de prix, livraison, contrôles) |
| `config/marketplace.php` | frais de livraison, seuil de livraison offerte, taux de commission |
| `database/migrations` | structure de la base |
| `database/seeders` | catégories et données de démonstration |
| `resources/js/Pages` | écrans Vue.js (acheteur, `Supplier/`, `Admin/`, `Auth/`) |
| `resources/js/Layouts` | gabarit boutique et gabarit des espaces pro |
| `resources/css/app.css` | charte graphique (couleurs, police, composants) |
| `routes/web.php` | toutes les adresses du site, en français |

## Prochaines étapes prévues

- Reversement automatique par l'API de l'agrégateur, si le contrat le permet.
- Messages vocaux et photos dans la messagerie.
- Version mobile installable (PWA).
- Mise en ligne sur OVHcloud avec Cloudflare.

Le taux général de commission (5 %) et les frais de livraison sont des exemples à
confirmer avec le client ; ils se règlent dans `config/marketplace.php` ou le
fichier `.env`.

## Licences

La police Montserrat (`public/fonts`) est sous licence SIL Open Font License,
voir `public/fonts/OFL-Montserrat.txt`.
