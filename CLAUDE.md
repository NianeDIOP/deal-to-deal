# Deal to Deal

Projet Laravel.

## Installation sur un autre PC (après `git pull origin main`)

1. `composer install` : il régénère les commandes du projet.
2. `php artisan migrate` : il crée les nouvelles tables (reversements, notes internes des commandes) et ajoute la commission par catégorie, le numéro de connexion des comptes, la présentation des boutiques (logo, quartier), le journal des messages WhatsApp et SMS, le journal d'activité, les visites du site, la boutique officielle et le compte Google relié.
3. Dans `.env`, mettre `APP_URL=http://127.0.0.1:8765` (le fichier `.env` n'est pas sur GitHub, il garde donc l'ancienne adresse).
4. `composer run dev` lance le site sur le port 8765.

## Mise en ligne

Voir DEPLOIEMENT.md.
