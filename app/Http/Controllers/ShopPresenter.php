<?php

namespace App\Http\Controllers;

use App\Models\Offer;
use App\Models\Shop;

class ShopPresenter
{
    /** Vitrine d'un fournisseur : chiffres réels de la plateforme et trois produits. */
    public static function card(Shop $shop): array
    {
        $offers = $shop->offers()->visible()->with(['product.category:id,name,icon', 'priceTiers'])
            ->orderByDesc('sold_count')->take(3)->get();

        return [
            ...$shop->only(['id', 'name', 'slug', 'city', 'area', 'description']),
            'logo_url' => $shop->logo_url,
            'is_official' => (bool) $shop->is_official,
            'products_count' => $shop->products_count ?? $shop->offers()->visible()->count(),
            'verified_year' => $shop->verified_at?->year,
            ...Shop::whereKey($shop->id)->withRating()->first()->ratingSummary(),
            'fastest_days' => $shop->offers()->visible()->min('delivery_days'),
            'products' => $offers->map(fn (Offer $o) => [
                'id' => $o->id,
                'name' => $o->product->name,
                'slug' => $o->product->slug,
                'unit' => $o->product->unit,
                'image_url' => $o->product->image_url,
                'icon' => $o->product->category?->icon,
                'price' => $o->discounted($o->price),
                'min_quantity' => $o->min_quantity,
            ])->values(),
        ];
    }
}
