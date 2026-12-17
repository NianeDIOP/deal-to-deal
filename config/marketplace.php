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
];
