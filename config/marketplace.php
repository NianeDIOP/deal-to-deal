<?php

return [
    // Frais de livraison par commande (en FCFA) et seuil de livraison offerte.
    'delivery_fee' => (int) env('MARKETPLACE_DELIVERY_FEE', 2000),
    'free_delivery_threshold' => (int) env('MARKETPLACE_FREE_DELIVERY_THRESHOLD', 300000),

    // Commission prélevée sur les ventes (exemple, à confirmer avec le client).
    'commission_rate' => (float) env('MARKETPLACE_COMMISSION_RATE', 0.05),
];
