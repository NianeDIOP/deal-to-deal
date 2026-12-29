<?php

return [
    // Frais de livraison par commande (en FCFA) et seuil de livraison offerte.
    'delivery_fee' => (int) env('MARKETPLACE_DELIVERY_FEE', 2000),
    'free_delivery_threshold' => (int) env('MARKETPLACE_FREE_DELIVERY_THRESHOLD', 300000),

    // Commission prélevée sur les ventes (exemple, à confirmer avec le client).
    'commission_rate' => (float) env('MARKETPLACE_COMMISSION_RATE', 0.05),

    // Prix d'une demande de devis pour le commerçant. 0 = gratuit (choix du lancement).
    // Le paiement de ce montant sera branché avec l'agrégateur avant d'activer un prix.
    'quote_request_fee' => (int) env('MARKETPLACE_QUOTE_REQUEST_FEE', 0),

    // Après la livraison : délai pour signaler un problème. Passé ce délai sans
    // réclamation, la réception est confirmée automatiquement.
    'dispute_window_hours' => (int) env('MARKETPLACE_DISPUTE_WINDOW_HOURS', 48),
    // Délai dans lequel l'équipe s'engage à trancher une réclamation.
    'dispute_deadline_hours' => (int) env('MARKETPLACE_DISPUTE_DEADLINE_HOURS', 72),

    // Une commande à payer en ligne et toujours impayée après ce délai est annulée (stock remis en vente).
    'unpaid_cancel_hours' => (int) env('MARKETPLACE_UNPAID_CANCEL_HOURS', 24),

    // Simulateur de paiement pour les essais (jamais actif en production).
    'payment_simulator' => (bool) env('PAYMENT_SIMULATOR', true),

    // Essais : envoie tous les e-mails à cette seule adresse. À laisser vide en production.
    'mail_always_to' => env('MAIL_ALWAYS_TO'),

    // Dossier des sauvegardes de la base (deploy/sauvegarder.sh), suivi par « État du serveur ».
    'backup_dir' => env('BACKUP_DIR'),

    // Fréquence de la tâche cron, en minutes : 1 sur un VPS, 60 sur un hébergement Web OVHcloud.
    'scheduler_every_minutes' => (int) env('SCHEDULER_EVERY_MINUTES', 1),

    // Hébergement sans accès SSH : page /installation/{jeton} qui lance les migrations
    // et crée le premier super administrateur. Vide = page désactivée.
    'install_token' => env('INSTALL_TOKEN'),
];
