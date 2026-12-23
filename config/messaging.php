<?php

return [
    // Coût estimé d'un message, pour le journal de l'administration (à ajuster avec les vrais tarifs).
    'cost' => [
        'whatsapp' => (float) env('MESSAGING_COST_WHATSAPP', 2.5), // FCFA par message de suivi (Meta, Sénégal)
        'sms' => (float) env('MESSAGING_COST_SMS', 20),            // FCFA par SMS de 160 caractères (Orange)
    ],
    'whatsapp' => [
        'api_url' => env('WHATSAPP_API_URL', 'https://graph.facebook.com'),
        'api_version' => env('WHATSAPP_API_VERSION', 'v23.0'),
    ],
    'orange' => [
        'api_url' => env('ORANGE_API_URL', 'https://api.orange.com'),
    ],
    // Délai maximum d'un envoi : au-delà, il est noté en échec et le site continue.
    'timeout' => (int) env('MESSAGING_TIMEOUT', 8),
];
