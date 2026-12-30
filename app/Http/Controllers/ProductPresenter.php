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
        // L'offre la moins chère, promotion comprise : c'est elle que la carte met en avant.
        $best = $offers->sortBy(fn (Offer $o) => $o->discounted($o->price))->first();

        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'unit' => $product->unit,
            'image_url' => $product->image_url,
            'price' => $best ? $best->discounted($best->price) : 0,
            'original_price' => $best?->hasPromo() ? $best->price : null,
            'promo_percent' => $best?->hasPromo() ? $best->promo_percent : null,
            'promo_ends_at' => $best?->hasPromo() ? $best->promo_ends_at->toIso8601String() : null,
            'best_stock' => (int) ($best?->stock ?? 0),
            'delivery_days' => $offers->min('delivery_days'),
            'is_new' => (bool) $product->created_at?->isAfter(now()->subDays(7)),
            'lowest_price' => (int) ($offers->map(fn (Offer $o) => $o->lowest_price)->min() ?? 0),
            'min_quantity' => (int) ($offers->min('min_quantity') ?? 0),
            'stock' => (int) $offers->sum('stock'),
            'sold_count' => (int) $offers->sum('sold_count'),
            'offers_count' => $offers->count(),
            ...$product->ratingSummary(),
            'category' => $product->category?->only(['id', 'name', 'icon']),
            'shop' => $single?->shop ? [...$single->shop->only(['id', 'name', 'slug', 'city']), 'is_official' => (bool) $single->shop->is_official] : null,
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
            'price' => $offer->discounted($offer->price),
            'original_price' => $offer->hasPromo() ? $offer->price : null,
            'promo_percent' => $offer->hasPromo() ? $offer->promo_percent : null,
            'promo_ends_at' => $offer->hasPromo() ? $offer->promo_ends_at->toIso8601String() : null,
            'lowest_price' => $offer->lowest_price,
            'min_quantity' => $offer->min_quantity,
            'stock' => $offer->stock,
            'delivery_days' => $offer->delivery_days,
            'sold_count' => $offer->sold_count,
            'price_tiers' => $offer->finalTiers(),
            'shop' => [
                ...$offer->shop->only(['id', 'name', 'slug', 'city']),
                'verified_at' => $offer->shop->verified_at?->toDateString(),
                'is_official' => (bool) $offer->shop->is_official,
                ...$offer->shop->ratingSummary(),
            ],
        ];
    }
}
