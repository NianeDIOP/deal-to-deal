<?php

// Messages d'erreur des formulaires, pour les règles utilisées par le site.
$size = fn (string $word) => [
    'numeric' => "Le champ « :attribute » doit être {$word} :value.",
];

return [
    'required' => 'Le champ « :attribute » est obligatoire.',
    'required_if' => 'Le champ « :attribute » est obligatoire.',
    'accepted' => 'Le champ « :attribute » doit être accepté.',
    'string' => 'Le champ « :attribute » doit être un texte.',
    'integer' => 'Le champ « :attribute » doit être un nombre entier.',
    'numeric' => 'Le champ « :attribute » doit être un nombre.',
    'boolean' => 'Le champ « :attribute » doit être oui ou non.',
    'array' => 'Le champ « :attribute » n\'est pas valide.',
    'email' => 'Cette adresse e-mail n\'est pas valide.',
    'date' => 'Le champ « :attribute » n\'est pas une date valide.',
    'after' => 'Le champ « :attribute » doit être une date après le :date.',
    'after_or_equal' => 'Le champ « :attribute » ne peut pas être une date passée.',
    'confirmed' => 'Les deux saisies du champ « :attribute » ne sont pas identiques.',
    'distinct' => 'Le champ « :attribute » contient un doublon.',
    'exists' => 'Le choix du champ « :attribute » n\'existe pas.',
    'in' => 'Le choix du champ « :attribute » n\'est pas valide.',
    'enum' => 'Le choix du champ « :attribute » n\'est pas valide.',
    'unique' => 'Cette valeur du champ « :attribute » est déjà utilisée.',
    'image' => 'Le fichier « :attribute » doit être une image.',
    'mimes' => 'Le fichier « :attribute » doit être au format :values.',
    'uploaded' => 'Le fichier « :attribute » n\'a pas pu être envoyé. Il est peut-être trop lourd.',
    'lt' => $size('inférieur à'),
    'lte' => $size('inférieur ou égal à'),
    'gt' => $size('supérieur à'),
    'gte' => $size('supérieur ou égal à'),
    'min' => [
        'numeric' => 'Le champ « :attribute » doit être au moins :min.',
        'string' => 'Le champ « :attribute » doit contenir au moins :min caractères.',
        'array' => 'Le champ « :attribute » doit contenir au moins :min éléments.',
        'file' => 'Le fichier « :attribute » doit peser au moins :min Ko.',
    ],
    'max' => [
        'numeric' => 'Le champ « :attribute » ne peut pas dépasser :max.',
        'string' => 'Le champ « :attribute » ne peut pas dépasser :max caractères.',
        'array' => 'Le champ « :attribute » ne peut pas contenir plus de :max éléments.',
        'file' => 'Le fichier « :attribute » ne peut pas dépasser :max Ko.',
    ],
    'between' => [
        'numeric' => 'Le champ « :attribute » doit être entre :min et :max.',
        'string' => 'Le champ « :attribute » doit contenir entre :min et :max caractères.',
    ],

    'current_password' => 'Mot de passe incorrect.',

    'custom' => [
        'email' => ['unique' => 'Un compte existe déjà avec cette adresse e-mail.'],
    ],

    // Noms affichés quand le formulaire n'en précise pas.
    'attributes' => [
        'email' => 'adresse e-mail', 'password' => 'mot de passe', 'name' => 'nom', 'phone' => 'téléphone', 'city' => 'ville',
        'body' => 'message', 'quantity' => 'quantité', 'price' => 'prix', 'stock' => 'stock', 'description' => 'description',
        'category_id' => 'catégorie', 'image' => 'photo', 'unit' => 'unité', 'min_quantity' => 'quantité minimum', 'delivery_days' => 'délai de livraison',
        'delivery_address' => 'adresse', 'note' => 'note', 'details' => 'précisions', 'rating' => 'note', 'comment' => 'commentaire', 'reply' => 'réponse',
        'status' => 'statut', 'role' => 'type de compte', 'message' => 'message', 'reason' => 'motif', 'product_id' => 'produit', 'offer_id' => 'offre',
    ],
];
