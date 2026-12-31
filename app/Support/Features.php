<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Fonctionnalités du site que le super administrateur peut couper ou rouvrir
 * depuis le centre de contrôle. Une fonctionnalité coupée disparaît des menus
 * et ses pages renvoient vers l'accueil avec un message.
 */
class Features
{
    /** clé => [nom, explication, groupe, état par défaut] ; ouvertes par défaut sauf mention '0'. */
    public const LIST = [
        'orders' => ['Commandes en ligne', 'Panier et passage de commande. Coupé, le site devient une simple vitrine : les acheteurs voient les produits mais ne peuvent plus commander.', 'Vente'],
        'quotes' => ['Demandes de devis', 'Les acheteurs publient une demande, les fournisseurs y répondent par un devis.', 'Vente'],
        'deals' => ['Offres du jour', 'Les promotions des fournisseurs sur l\'accueil et la sélection « Offres du jour ».', 'Vente'],
        'messaging' => ['Messagerie', 'Échanges écrits entre un acheteur et un fournisseur.', 'Échanges'],
        'reviews' => ['Avis clients', 'Les acheteurs notent leur commande reçue ; les notes s\'affichent sur les produits.', 'Échanges'],
        'shops_directory' => ['Liste des fournisseurs', 'La page publique « Fournisseurs » et les vitrines des boutiques.', 'Vitrine'],
        'install_app' => ['Installer l\'application', 'Le bouton et le bandeau « Installer » pour ajouter le site à l\'écran d\'accueil du téléphone.', 'Vitrine'],
        'login_code' => ['Connexion par code', 'Se connecter sans mot de passe, avec un code à 6 chiffres reçu par WhatsApp, SMS ou e-mail. Ne s\'affiche que si un de ces envois est branché.', 'Comptes'],
        'login_google' => ['Connexion avec Google', 'Le bouton « Continuer avec Google » à la connexion et à l\'inscription. Ne s\'affiche qu\'une fois les clés Google enregistrées dans Paramètres du site.', 'Comptes'],
        'email_verification' => ['Vérification de l\'e-mail', 'Chaque nouveau compte doit confirmer son adresse e-mail par un lien avant d\'utiliser son espace. À ouvrir une fois l\'envoi des e-mails branché.', 'Comptes', '0'],
        'visit_stats' => ['Statistiques de visites', 'Compte les pages vues, sans cookie et sans garder l\'adresse IP des visiteurs.', 'Technique'],
    ];

    public static function on(string $key): bool
    {
        return Setting::value("feature.{$key}", self::LIST[$key][3] ?? '1') !== '0';
    }

    /** Toutes les fonctionnalités et leur état, pour les pages. */
    public static function states(): array
    {
        return collect(self::LIST)->mapWithKeys(fn ($f, $key) => [$key => self::on($key)])->all();
    }
}
