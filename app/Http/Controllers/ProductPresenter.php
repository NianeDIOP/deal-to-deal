<?php

namespace App\Http\Controllers;

use App\Models\Offer;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Forme commune des produits et des offres envoyés aux pages Vue.
 * La carte produit résume toutes les offres en vente : meilleur prix,
 * nombre de fournisseurs, plus petit minimum de commande.
 */
class ProductPresenter
{
    public static function card(Product $product): array
    {
        $offers = $product->relationLoaded('sellingOffers') ? $product->sellingOffers : $product->sellingOffers()->with('priceTiers', 'shop')->get();
        $single = $offers->count() === 1 ? $offers->first() : null;

        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'unit' => $product->unit,
            'image_url' => $product->image_url,
            'price' => (int) ($offers->min('price') ?? 0),
            'lowest_price' => (int) ($offers->map(fn (Offer $o) => $o->lowest_price)->min() ?? 0),
            'min_quantity' => (int) ($offers->min('min_quantity') ?? 0),
            'stock' => (int) $offers->sum('stock'),
            'sold_count' => (int) $offers->sum('sold_count'),
            'offers_count' => $offers->count(),
            'category' => $product->category?->only(['id', 'name', 'icon']),
            'shop' => $single?->shop?->only(['id', 'name', 'slug', 'city']),
        ];
    }

    public static function cards(Collection $products): Collection
    {
        return $products->map(fn (Product $p) => self::card($p))->values();
    }

    /** Une offre telle que l'acheteur la compare sur la fiche produit. */
    public static function offer(Offer $offer): array
    {
        return [
            'id' => $offer->id,
            'price' => $offer->price,
            'lowest_price' => $offer->lowest_price,
            'min_quantity' => $offer->min_quantity,
            'stock' => $offer->stock,
            'delivery_days' => $offer->delivery_days,
            'sold_count' => $offer->sold_count,
            'price_tiers' => $offer->priceTiers->map->only(['min_quantity', 'unit_price'])->values(),
            'shop' => [
                ...$offer->shop->only(['id', 'name', 'slug', 'city']),
                'verified_at' => $offer->shop->verified_at?->toDateString(),
            ],
        ];
    }
}
