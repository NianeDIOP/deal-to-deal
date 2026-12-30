<?php

namespace App\Support;

use App\Models\Setting;

/** Référencement : textes par défaut des moteurs de recherche, indexation, codes de vérification. */
class Seo
{
    /** Espaces privés : jamais proposés aux moteurs de recherche. */
    public const PRIVATE = ['/admin', '/fournisseur', '/panier', '/commande', '/mes-commandes', '/messages', '/reclamations', '/demandes-de-devis', '/paiement', '/installation', '/alertes-email', '/mot-de-passe'];

    public static function indexing(): bool
    {
        return Setting::value('seo.indexing', '1') !== '0';
    }

    public static function title(): string
    {
        return Setting::value('seo.title') ?: SiteSettings::name().' · Grossistes et fournisseurs du Sénégal';
    }

    public static function description(): string
    {
        return Setting::value('seo.description')
            ?: 'Achetez en gros auprès de fournisseurs vérifiés du Sénégal : textile, chaussures, électronique, alimentation. Paiement Wave, Orange Money ou à la livraison.';
    }

    public static function google(): ?string
    {
        return Setting::value('seo.google') ?: null;
    }

    public static function bing(): ?string
    {
        return Setting::value('seo.bing') ?: null;
    }

    /** Balises de la page : celles fournies par la page, sinon les textes par défaut. */
    public static function head(array $props, string $path): array
    {
        $meta = $props['meta'] ?? [];
        $private = collect(self::PRIVATE)->contains(fn ($p) => $path === $p || str_starts_with($path, $p.'/'));

        return [
            'title' => $meta['title'] ?? self::title(),
            'description' => mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags($meta['description'] ?? self::description()))), 0, 160),
            'image' => $meta['image'] ?? url('/images/app/icone-512.png'),
            'url' => url($path),
            'index' => self::indexing() && ! $private,
            'google' => self::google(),
            'bing' => self::bing(),
        ];
    }
}
