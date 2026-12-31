<?php

namespace App\Messaging;

use InvalidArgumentException;

/**
 * Les messages WhatsApp et SMS du site.
 *
 * Chaque texte est aussi un « modèle » à créer dans le Gestionnaire WhatsApp de Meta,
 * catégorie « Utilitaire », langue « Français », avec le même nom et le même texte,
 * {{1}}, {{2}}… à la place des valeurs (voir le README). WhatsApp refuse tout message
 * qui n'est pas un modèle validé, sauf en réponse à un client dans les 24 h.
 *
 * important : envoyé aussi par SMS quand WhatsApp n'est pas possible (un SMS coûte environ
 * 8 fois plus). Les autres messages ne partent que par WhatsApp.
 */
class Templates
{
    public const ALL = [
        'commande_recue' => [
            'label' => 'Nouvelle commande (fournisseur)',
            'params' => ['référence', 'montant', 'lien'],
            'text' => 'Nouvelle commande {{1}} de {{2}} sur DEAL TO DEAL. Ouvrez {{3}} pour la confirmer rapidement.',
            'important' => true,
        ],
        'commande_suivi' => [
            'label' => 'Suivi de commande (acheteur)',
            'params' => ['référence', 'étape', 'lien'],
            'text' => 'Votre commande DEAL TO DEAL {{1}} est {{2}}. Suivez-la sur {{3}} à tout moment.',
            'important' => true,
        ],
        'devis_recu' => [
            'label' => 'Devis reçu (acheteur)',
            'params' => ['fournisseur', 'demande', 'lien'],
            'text' => 'Vous avez reçu un devis de {{1}} pour « {{2}} ». Comparez les offres sur {{3}} avant qu\'elles expirent.',
            'important' => false,
        ],
        'nouveau_message' => [
            'label' => 'Nouveau message (acheteur et fournisseur)',
            'params' => ['expéditeur', 'lien'],
            'text' => 'Nouveau message de {{1}} sur DEAL TO DEAL. Répondez sur {{2}} : une réponse ici ne lui arrive pas.',
            'important' => false,
        ],
        'reclamation' => [
            'label' => 'Réclamation (acheteur et fournisseur)',
            'params' => ['référence', 'situation', 'lien'],
            'text' => 'Réclamation DEAL TO DEAL {{1}} : {{2}}. Suivez le dossier sur {{3}} dès maintenant.',
            'important' => true,
        ],
        'reversement_envoye' => [
            'label' => 'Reversement envoyé (fournisseur)',
            'params' => ['montant', 'compte', 'référence'],
            'text' => 'DEAL TO DEAL vous a envoyé {{1}} sur votre compte {{2}} (référence {{3}}). Le détail est dans votre espace.',
            'important' => true,
        ],
        'boutique_validee' => [
            'label' => 'Boutique validée (fournisseur)',
            'params' => ['boutique', 'lien'],
            'text' => 'Votre boutique {{1}} est validée sur DEAL TO DEAL : vos produits sont visibles. Ouvrez {{2}} pour gérer votre espace.',
            'important' => true,
        ],
        'mot_de_passe' => [
            'label' => 'Mot de passe oublié',
            'params' => ['lien', 'minutes'],
            'text' => 'Pour choisir un nouveau mot de passe DEAL TO DEAL, ouvrez {{1}} dans les {{2}} minutes. Ne partagez ce lien avec personne.',
            'important' => true,
        ],
        'code_connexion' => [
            'label' => 'Code de connexion (catégorie « Authentification » chez Meta)',
            'params' => ['code', 'minutes'],
            'text' => 'Votre code de connexion DEAL TO DEAL est {{1}}. Il expire dans {{2}} minutes. Ne le donnez à personne, même à notre équipe.',
            'important' => true,
            // Chez Meta : catégorie « Authentification » (et non « Utilitaire »). Le code n'est jamais gardé dans le journal.
            'secret' => [1],
        ],
        'essai' => [
            'label' => 'Message d\'essai (administration)',
            'params' => ['date'],
            'text' => 'Message d\'essai de DEAL TO DEAL envoyé le {{1}}. Les envois fonctionnent.',
            'important' => true,
        ],
    ];

    public static function get(string $name): array
    {
        if (! isset(self::ALL[$name])) {
            throw new InvalidArgumentException("Modèle de message inconnu : {$name}");
        }

        return ['name' => $name, ...self::ALL[$name]];
    }

    /** Le texte gardé dans le journal : les valeurs secrètes (code) sont masquées. */
    public static function forLog(string $name, array $values): string
    {
        foreach (self::get($name)['secret'] ?? [] as $position) {
            $values[$position - 1] = '••••••';
        }

        return self::render($name, $values);
    }

    /** Le texte avec ses valeurs, tel que le destinataire le lit. */
    public static function render(string $name, array $values): string
    {
        $template = self::get($name);
        if (count($values) !== count($template['params'])) {
            throw new InvalidArgumentException("Le modèle {$name} attend ".count($template['params']).' valeurs.');
        }

        return preg_replace_callback('/\{\{(\d+)\}\}/', fn ($m) => (string) $values[(int) $m[1] - 1], $template['text']);
    }
}
